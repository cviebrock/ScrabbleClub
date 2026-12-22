<?php

namespace App\Queries;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use App\Models\Rating;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everything shown on one player's page, for one year or for all time.
 */
class PlayerProfile
{
    public function __construct(private readonly Player $player, private readonly ?int $year = null) {}

    /**
     * @return object{games_played: int, dates_played: int, wins: int, ties: int, losses: int, average_score: int, average_opponent_score: int, average_spread: int}
     */
    public function summary(): object
    {
        $row = $this->games()->toBase()->selectRaw('
            count(*) as games_played,
            count(distinct date) as dates_played,
            count(*) filter (where spread > 0) as wins,
            count(*) filter (where spread = 0) as ties,
            count(*) filter (where spread < 0) as losses,
            round(avg(player_score)) as average_score,
            round(avg(opponent_score)) as average_opponent_score,
            round(avg(spread)) as average_spread
        ')->first();

        return (object) array_map('intval', (array) $row);
    }

    /**
     * @return array{count: int, phoney: int, best: Bingo|null, worst: Bingo|null, best_phoney: Bingo|null}
     */
    public function bingos(): array
    {
        $scored = fn (): Builder => $this->bingoQuery()->where('score', '>', 0);

        return [
            'count'       => $this->bingoQuery()->count(),
            'phoney'      => $this->bingoQuery()->where('is_valid', false)->count(),
            'best'        => $scored()->orderByDesc('score')->first(),
            'worst'       => $scored()->orderBy('score')->first(),
            'best_phoney' => $scored()->where('is_valid', false)->orderByDesc('score')->first(),
        ];
    }

    /**
     * The games that stand out. Each is null when the player has no games.
     *
     * @return array<string, Game|null>
     */
    public function highlights(): array
    {
        $pick = fn (string $order, ?string $where = null): ?Game => $this->games()
            ->with(['player', 'opponent'])
            ->when($where, fn (Builder $query) => $query->whereRaw($where))
            ->orderByRaw($order)
            ->orderByDesc('date')
            ->first();

        return [
            'high_score'    => $pick('player_score desc'),
            'high_loss'     => $pick('player_score desc', 'spread < 0'),
            'low_score'     => $pick('player_score asc'),
            'best_win'      => $pick('spread desc'),
            'worst_loss'    => $pick('spread asc'),
            'best_combined' => $pick('player_score + opponent_score desc'),
        ];
    }

    /**
     * @return Collection<int, Rating>
     */
    public function ratings(): Collection
    {
        return Rating::query()
            ->where('player_id', $this->player->id)
            ->when($this->year, fn (Builder $query) => $query->whereBetween('date', ["{$this->year}-01-01", "{$this->year}-12-31"]))
            ->orderBy('date')
            ->get();
    }

    /**
     * @return Collection<int, Game>
     */
    public function gameList(): Collection
    {
        return $this->games()->with(['player', 'opponent'])->orderBy('date')->orderBy('id')->get();
    }

    /**
     * @return Collection<int, Bingo>
     */
    public function bingoList(): Collection
    {
        return $this->bingoQuery()->orderByDesc('date')->orderBy('id')->get();
    }

    /**
     * @return Builder<Game>
     */
    private function games(): Builder
    {
        return Game::query()
            ->where('player_id', $this->player->id)
            ->when($this->year, fn (Builder $query) => $query->inYear($this->year));
    }

    /**
     * @return Builder<Bingo>
     */
    private function bingoQuery(): Builder
    {
        return Bingo::query()
            ->where('player_id', $this->player->id)
            ->when($this->year, fn (Builder $query) => $query->whereBetween('date', ["{$this->year}-01-01", "{$this->year}-12-31"]));
    }
}
