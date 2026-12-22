<?php

namespace App\Queries;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\GameResult;
use App\Models\Rating;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What happened on one club night. Used by the home page sidebar and the Game Night Summary page.
 * Only complete games count: a game with no matching row is still being entered, so nothing here refers to it.
 */
class GameNightSummary
{
    public function __construct(public readonly string $date) {}

    /**
     * The date of the most recent night with games, if any.
     */
    public static function latestDate(): ?string
    {
        $date = Game::query()->complete()->max('date');

        return $date === null ? null : substr((string) $date, 0, 10);
    }

    /**
     * Every date that has games, newest first.
     *
     * @return list<string>
     */
    public static function dates(): array
    {
        return DB::table('games')->whereNotNull('matching_game_id')->distinct()->orderByDesc('date')->pluck('date')
            ->map(fn ($date): string => substr((string) $date, 0, 10))
            ->all();
    }

    /**
     * @return array{total_players: int, total_games: int, average_score: float}
     */
    public function overall(): array
    {
        $players = $this->completeGames()->distinct()->count('player_id');
        $row = GameResult::query()->where('date', $this->date)
            ->toBase()
            ->selectRaw('count(*) as total_games, avg(winner_score + loser_score) / 2 as average_score')
            ->first();

        return [
            'total_players' => $players,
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
        return $this->completeGames()->with(['player', 'opponent'])->orderByDesc('player_score')->orderBy('id')->limit($limit)->get();
    }

    /**
     * The five biggest rating gains of the night.
     *
     * @return Collection<int, Rating>
     */
    public function bestPerformances(int $limit = 5): Collection
    {
        return Rating::query()->with('player')->where('date', $this->date)->biggestGainFirst()->limit($limit)->get();
    }

    /**
     * Everyone's rating calculation for the night.
     *
     * @return Collection<int, Rating>
     */
    public function ratings(): Collection
    {
        return Rating::query()->with('player')->where('date', $this->date)->biggestGainFirst()->get();
    }

    /**
     * Each complete game once, as the winner's row (or for a tie the row of the higher player id).
     *
     * @return Collection<int, Game>
     */
    public function games(): Collection
    {
        return Game::query()->with(['player', 'opponent'])
            ->whereIn('id', GameResult::query()->where('date', $this->date)->select('id'))
            ->orderByDesc('spread')
            ->orderBy('id')
            ->get();
    }

    /**
     * @return Builder<Game>
     */
    private function completeGames(): Builder
    {
        return Game::query()->complete()->where('date', $this->date);
    }
}
