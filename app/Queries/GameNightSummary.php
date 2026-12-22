<?php

namespace App\Queries;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Rating;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What happened on one club night. Used by the home page sidebar and the Game Night Summary page.
 */
class GameNightSummary
{
    public function __construct(public readonly string $date) {}

    /**
     * The date of the most recent night with games, if any.
     */
    public static function latestDate(): ?string
    {
        $date = Game::query()->max('date');

        return $date === null ? null : substr((string) $date, 0, 10);
    }

    /**
     * Every date that has games, newest first.
     *
     * @return list<string>
     */
    public static function dates(): array
    {
        return DB::table('games')->distinct()->orderByDesc('date')->pluck('date')
            ->map(fn ($date): string => substr((string) $date, 0, 10))
            ->all();
    }

    /**
     * @return array{total_players: int, total_games: int, average_score: float}
     */
    public function overall(): array
    {
        $row = DB::table('games')->where('date', $this->date)
            ->selectRaw('count(*) / 2 as total_games, count(distinct player_id) as total_players, avg(player_score) as average_score')
            ->first();

        return [
            'total_players' => (int) $row->total_players,
            'total_games'   => (int) $row->total_games,
            'average_score' => (float) $row->average_score,
        ];
    }

    /**
     * @return Collection<int, Bingo>
     */
    public function bingos(int $limit = 5): Collection
    {
        return Bingo::query()->with('player')->where('date', $this->date)->orderByRaw('score desc nulls last')->orderBy('id')->limit($limit)->get();
    }

    /**
     * The highest individual scores of the night.
     *
     * @return Collection<int, Game>
     */
    public function highScores(int $limit = 5): Collection
    {
        return Game::query()->with(['player', 'opponent'])->where('date', $this->date)->orderByDesc('player_score')->orderBy('id')->limit($limit)->get();
    }

    /**
     * The five biggest rating gains of the night.
     *
     * @return Collection<int, Rating>
     */
    public function bestPerformances(int $limit = 5): Collection
    {
        return Rating::query()->with('player')->where('date', $this->date)
            ->orderByRaw('(ending_rating::int - starting_rating::int) desc nulls last')
            ->orderByRaw('performance_rating desc nulls last')
            ->limit($limit)
            ->get();
    }

    /**
     * Everyone's rating calculation for the night.
     *
     * @return Collection<int, Rating>
     */
    public function ratings(): Collection
    {
        return Rating::query()->with('player')->where('date', $this->date)
            ->orderByRaw('(ending_rating::int - starting_rating::int) desc nulls last')
            ->orderByRaw('performance_rating desc nulls last')
            ->get();
    }

    /**
     * Each game once: the winner's row, or for a tie the row of the higher player id.
     *
     * @return Collection<int, Game>
     */
    public function games(): Collection
    {
        return Game::query()->with(['player', 'opponent'])->where('date', $this->date)
            ->whereRaw('(spread > 0 or (spread = 0 and player_id > opponent_id))')
            ->orderByDesc('spread')
            ->orderBy('id')
            ->get();
    }
}
