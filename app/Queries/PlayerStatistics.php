<?php

namespace App\Queries;

use App\Models\Game;
use App\Models\GameResult;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The per-player table on the Players page, for one year.
 */
class PlayerStatistics
{
    /**
     * @return Collection<int, \stdClass>
     */
    public function forYear(int $year): Collection
    {
        $range = ["{$year}-01-01", "{$year}-12-31"];

        $players = DB::table('players as p')
            ->join('games as g', 'g.player_id', '=', 'p.id')
            ->whereBetween('g.date', $range)
            ->groupBy('p.id', 'p.firstname', 'p.lastname')
            ->orderByDesc('games_played')
            ->orderBy('p.lastname')
            ->selectRaw('
                p.id, p.firstname, p.lastname,
                count(g.id) as games_played,
                count(*) filter (where g.spread > 0) as wins,
                count(*) filter (where g.spread = 0) as ties,
                count(*) filter (where g.spread < 0) as losses,
                round(avg(g.player_score)) as average_score,
                round(avg(g.opponent_score)) as average_opponent_score,
                round(avg(g.spread)) as average_spread,
                max(g.player_score) as best_score
            ')
            ->get();

        $bingos = DB::table('bingos')
            ->whereBetween('date', $range)
            ->groupBy('player_id')
            ->selectRaw('player_id, count(*) as played, count(*) filter (where not is_valid) as phonies')
            ->get()
            ->keyBy('player_id');

        $ratings = $this->latestRatings($range[1]);

        /** @var Collection<int, \stdClass> $statistics */
        $statistics = $players->map(function (object $row) use ($bingos, $ratings): object {
            $bingo = $bingos->get($row->id);

            return (object) [
                'id'                     => (int) $row->id,
                'full_name'              => trim("{$row->firstname} {$row->lastname}"),
                'games_played'           => (int) $row->games_played,
                'wins'                   => (int) $row->wins,
                'ties'                   => (int) $row->ties,
                'losses'                 => (int) $row->losses,
                'average_score'          => (int) $row->average_score,
                'average_opponent_score' => (int) $row->average_opponent_score,
                'average_spread'         => (int) $row->average_spread,
                'best_score'             => (int) $row->best_score,
                'rating'                 => $ratings->get($row->id),
                'bingos'                 => (int) ($bingo->played ?? 0),
                'phoniness'              => $bingo ? $bingo->phonies / $bingo->played : null,
            ];
        });

        return $statistics;
    }

    /**
     * The number of games played by everyone in the year, counted once per game rather than once per player.
     */
    public function totalGames(int $year): int
    {
        return GameResult::query()->inYear($year)->count();
    }

    /**
     * The date of the last game in the year, if there was one.
     */
    public function lastGameDate(int $year): ?string
    {
        return Game::query()->inYear($year)->max('date');
    }

    /**
     * Each player's rating after their last rated night on or before the date.
     *
     * @return Collection<int, int>
     */
    private function latestRatings(string $onOrBefore): Collection
    {
        return DB::table('ratings')
            ->whereNotNull('ending_rating')
            ->where('date', '<=', $onOrBefore)
            ->orderBy('player_id')
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->distinct('player_id')
            ->pluck('ending_rating', 'player_id')
            ->map(fn ($rating): int => (int) $rating);
    }
}
