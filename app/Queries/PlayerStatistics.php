<?php

namespace App\Queries;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\GameResult;
use App\Models\Player;
use App\Support\Phoniness;
use App\Support\WinRecord;
use Illuminate\Support\Collection;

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
        $records = Game::query()
            ->inYear($year)
            ->withRecordTotals()
            ->toBase()
            ->groupBy('player_id')
            ->selectRaw('player_id, max(player_score) as best_score');

        $players = Player::query()
            ->joinSub($records, 'records', 'records.player_id', '=', 'players.id')
            ->select(['players.id', 'players.firstname', 'players.lastname', 'records.*'])
            ->orderByDesc('records.games_played')
            ->orderBy('players.lastname')
            ->get();

        $bingos = Bingo::query()
            ->inYear($year)
            ->toBase()
            ->groupBy('player_id')
            ->selectRaw('player_id, count(*) as played, count(*) filter (where not is_valid) as phonies')
            ->get()
            ->keyBy('player_id');

        $ratings = LatestRatings::onOrBefore(Game::yearBounds($year)[1]);

        /** @var Collection<int, \stdClass> $statistics */
        $statistics = $players->map(function (Player $player) use ($bingos, $ratings): object {
            $row = (object) $player->getAttributes();
            $bingo = $bingos->get($row->id);

            return (object) [
                'id'                     => (int) $row->id,
                'full_name'              => $player->full_name,
                'games_played'           => (int) $row->games_played,
                'wins'                   => (int) $row->wins,
                'ties'                   => (int) $row->ties,
                'losses'                 => (int) $row->losses,
                'points'                 => WinRecord::points((int) $row->wins, (int) $row->ties),
                'win_percentage'         => WinRecord::percentage((int) $row->wins, (int) $row->ties, (int) $row->games_played),
                'average_score'          => (int) $row->average_score,
                'average_opponent_score' => (int) $row->average_opponent_score,
                'average_spread'         => (int) $row->average_spread,
                'best_score'             => (int) $row->best_score,
                'rating'                 => $ratings->get($row->id),
                'bingos'                 => (int) ($bingo->played ?? 0),
                'phoniness'              => $bingo ? Phoniness::percentage((int) $bingo->phonies, (int) $bingo->played) : null,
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
}
