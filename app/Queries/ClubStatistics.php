<?php

namespace App\Queries;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\GameResult;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The Club Statistics page, for one year or for all time.
 */
class ClubStatistics
{
    public function __construct(private readonly ?int $year = null) {}

    /**
     * @return array{total_games: int, total_dates: int, average_score: float, players_per_date: float, total_bingos: int, valid_bingos: int}
     */
    public function overall(): array
    {
        $games = GameResult::query()
            ->when($this->year, fn (Builder $query) => $query->inYear($this->year))
            ->toBase()
            ->selectRaw('count(*) as total_games, count(distinct date) as total_dates, avg(winner_score + loser_score) / 2 as average_score')
            ->first();
        $bingos = $this->bingos()->toBase()->selectRaw('count(*) as total_bingos, count(*) filter (where is_valid) as valid_bingos')->first();
        $attendance = $this->attendance();

        return [
            'total_games'      => (int) $games->total_games,
            'total_dates'      => (int) $games->total_dates,
            'average_score'    => (float) $games->average_score,
            'players_per_date' => $attendance->isEmpty() ? 0.0 : $attendance->avg('players'),
            'total_bingos'     => (int) $bingos->total_bingos,
            'valid_bingos'     => (int) $bingos->valid_bingos,
        ];
    }

    /**
     * How many different players played on each date.
     *
     * @return \Illuminate\Support\Collection<int, \stdClass>
     */
    public function attendance(): \Illuminate\Support\Collection
    {
        /** @var \Illuminate\Support\Collection<int, \stdClass> $attendance */
        $attendance = DB::table('games')
            ->when($this->year, fn ($query) => $query->whereBetween('date', ["{$this->year}-01-01", "{$this->year}-12-31"]))
            ->groupBy('date')
            ->orderBy('date')
            ->selectRaw('date, count(distinct player_id) as players')
            ->get()
            ->map(fn (object $row): object => (object) ['date' => substr($row->date, 0, 10), 'players' => (int) $row->players]);

        return $attendance;
    }

    /**
     * @return array<string, Collection<int, Game>>
     */
    public function records(): array
    {
        $top = fn (string $order, ?string $where = null): Collection => $this->games()
            ->with(['player', 'opponent'])
            ->when($where, fn (Builder $query) => $query->whereRaw($where))
            ->orderByRaw($order)
            ->orderByDesc('date')
            ->limit(10)
            ->get();

        return [
            'high_scores'      => $top('player_score desc, opponent_score desc'),
            'high_losses'      => $top('opponent_score desc', 'spread > 0'),
            'biggest_spreads'  => $top('spread desc'),
            'highest_combined' => $top('player_score + opponent_score desc', 'spread >= 0'),
        ];
    }

    /**
     * @return Collection<int, Bingo>
     */
    public function bestBingos(): Collection
    {
        return $this->bingos()->with('player')->orderByRaw('score desc nulls last')->orderByDesc('date')->limit(10)->get();
    }

    /**
     * @return Builder<Game>
     */
    private function games(): Builder
    {
        return Game::query()->when($this->year, fn (Builder $query) => $query->inYear($this->year));
    }

    /**
     * @return Builder<Bingo>
     */
    private function bingos(): Builder
    {
        return Bingo::query()->when($this->year, fn (Builder $query) => $query->whereBetween('date', ["{$this->year}-01-01", "{$this->year}-12-31"]));
    }
}
