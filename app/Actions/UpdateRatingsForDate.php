<?php

namespace App\Actions;

use App\Models\Game;
use App\Models\Player;
use App\Models\Rating;
use App\Support\RatingCalculator;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the ratings from a date onwards. Only complete (matched) games count, because a game
 * only one player has entered has not been confirmed by the other. Ratings carry from night to night, so changing one
 * night changes every later one: everything on or after the date is recalculated in order, from
 * the ratings the players had going into it.
 */
class UpdateRatingsForDate
{
    /**
     * Replace the stored ratings on and after the date.
     *
     * @return int The number of nights recalculated.
     */
    public function handle(CarbonInterface $from): int
    {
        $nights = $this->calculate($from);

        DB::transaction(function () use ($from, $nights): void {
            Rating::query()->where('date', '>=', $from->toDateString())->delete();

            $now = now();

            foreach ($nights as $date => $rows) {
                foreach (array_chunk($rows, 500) as $chunk) {
                    Rating::query()->insert(array_map(fn (array $row): array => $row + [
                        'date'       => $date,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $chunk));
                }
            }
        });

        return count($nights);
    }

    /**
     * Work out the ratings for every night from the date on, without saving anything.
     *
     * @return array<string, list<array<string, float|int>>> Ratings rows for each night, keyed by date.
     */
    public function calculate(CarbonInterface $from): array
    {
        $start = $from->toDateString();

        /** @var array<int, int> $initial What each player is rated on their first rated night. */
        $initial = Player::query()->toBase()->pluck('initial_rating', 'id')
            ->map(fn (mixed $rating): int => (int) $rating)
            ->all();

        /** @var array<int, int> $rated */
        $rated = DB::table('ratings')
            ->selectRaw('distinct on (player_id) player_id, ending_rating')
            ->where('date', '<', $start)
            ->whereNotNull('ending_rating')
            ->orderBy('player_id')
            ->orderByDesc('date')
            ->pluck('ending_rating', 'player_id')
            ->map(fn (mixed $rating): int => (int) $rating)
            ->all();

        /** @var array<int, int> $ratings Each player's rating as of the latest night processed. */
        $ratings = $rated + $initial;

        /** @var array<int, int> $completeGames Complete games each player has played before the night. */
        $completeGames = Game::query()->toBase()
            ->where('date', '<', $start)
            ->whereNotNull('matching_game_id')
            ->groupBy('player_id')
            ->selectRaw('player_id, count(*) as games')
            ->pluck('games', 'player_id')
            ->map(fn (mixed $games): int => (int) $games)
            ->all();

        $nights = [];

        $games = Game::query()->toBase()
            ->where('date', '>=', $start)
            ->whereNotNull('matching_game_id')
            ->orderBy('date')
            ->orderBy('id')
            ->get(['date', 'player_id', 'opponent_id', 'spread', 'matching_game_id'])
            ->groupBy(fn (object $game): string => Carbon::parse($game->date)->toDateString());

        foreach ($games as $date => $night) {
            $nights[$date] = $this->calculateNight($night, $ratings, $completeGames);
        }

        return $nights;
    }

    /**
     * Rate one night and carry the results into the players' running ratings.
     *
     * @param  iterable<object>  $games  The night's game rows.
     * @param  array<int, int>  $ratings
     * @param  array<int, int>  $completeGames
     * @return list<array<string, float|int>>
     */
    private function calculateNight(iterable $games, array &$ratings, array &$completeGames): array
    {
        $tallies = [];

        foreach ($games as $game) {
            $playerId = (int) $game->player_id;
            $tally = $tallies[$playerId] ??= ['played' => 0, 'won' => 0.0, 'plusMinus' => 0, 'opponents' => 0];

            $tally['played']++;
            $tally['opponents'] += $ratings[(int) $game->opponent_id];

            if ($game->spread > 0) {
                $tally['won']++;
                $tally['plusMinus']++;
            } elseif ($game->spread === 0) {
                $tally['won'] += 0.5;
            } else {
                $tally['plusMinus']--;
            }

            $tallies[$playerId] = $tally;
        }

        $rows = [];
        $endings = [];

        foreach ($tallies as $playerId => $tally) {
            $starting = $ratings[$playerId];

            $rows[] = ['player_id' => $playerId] + RatingCalculator::calculate(
                $starting,
                RatingCalculator::kFactor($completeGames[$playerId] ?? 0, $starting),
                $tally['played'],
                $tally['won'],
                $tally['plusMinus'],
                $tally['opponents'],
            );
            $endings[$playerId] = end($rows)['ending_rating'];
        }

        // Ratings change only once the whole night has been rated, so everyone's opponents were rated as they arrived.
        foreach ($endings as $playerId => $ending) {
            $ratings[$playerId] = $ending;
        }

        foreach ($games as $game) {
            $completeGames[(int) $game->player_id] = ($completeGames[(int) $game->player_id] ?? 0) + 1;
        }

        return $rows;
    }
}
