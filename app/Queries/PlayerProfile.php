<?php

namespace App\Queries;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use App\Models\Rating;
use App\Support\Phoniness;
use App\Support\WinRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Everything shown on one player's page, for one year or for all time.
 */
class PlayerProfile
{
    public function __construct(private readonly Player $player, private readonly ?int $year = null) {}

    /**
     * @return object{games_played: int, dates_played: int, wins: int, ties: int, losses: int, average_score: int, average_opponent_score: int, average_spread: int, points: float, win_percentage: float}
     */
    public function summary(): object
    {
        $row = $this->games()->withRecordTotals()->selectRaw('count(distinct date) as dates_played')->toBase()->first();

        $summary = array_map(intval(...), (array) $row);

        return (object) [
            ...$summary,
            'points'         => WinRecord::points($summary['wins'], $summary['ties']),
            'win_percentage' => WinRecord::percentage($summary['wins'], $summary['ties'], $summary['games_played']),
        ];
    }

    /**
     * @return array{count: int, phoney: int, phoniness: float|null, best: Bingo|null, worst: Bingo|null, best_phoney: Bingo|null}
     */
    public function bingos(): array
    {
        $scored = fn (): Builder => $this->bingoQuery()->where('score', '>', 0);

        $count = $this->bingoQuery()->count();
        $phoney = $this->bingoQuery()->where('is_valid', false)->count();

        return [
            'count'       => $count,
            'phoney'      => $phoney,
            'phoniness'   => Phoniness::percentage($phoney, $count),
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
        return [
            'high_score'    => $this->pickGame('player_score desc'),
            'high_loss'     => $this->pickGame('player_score desc', 'spread < 0'),
            'low_score'     => $this->pickGame('player_score asc'),
            'best_win'      => $this->pickGame('spread desc'),
            'worst_loss'    => $this->pickGame('spread asc'),
            'best_combined' => $this->pickGame('player_score + opponent_score desc'),
        ];
    }

    /**
     * @param  literal-string  $order  A raw ORDER BY expression.
     * @param  literal-string  $where  A raw WHERE expression.
     */
    private function pickGame(string $order, string $where = 'true'): ?Game
    {
        return $this->games()
            ->with(['player', 'opponent'])
            ->whereRaw($where)
            ->orderByRaw($order)
            ->orderByDesc('date')
            ->first();
    }

    /**
     * @return Collection<int, Rating>
     */
    public function ratings(): Collection
    {
        return Rating::query()
            ->where('player_id', $this->player->id)
            ->when($this->year, fn (Builder $query) => $query->inYear($this->year))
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
            ->when($this->year, fn (Builder $query) => $query->inYear($this->year));
    }
}
