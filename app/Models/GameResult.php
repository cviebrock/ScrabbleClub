<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A read-only model over the `game_results` view: one row per complete game, from the winner's point of view
 * (for a tie, the player with the higher id). `id` is the id of that row in the games table.
 *
 * @property CarbonInterface $date
 * @property int $winner_id
 * @property int $loser_id
 * @property int $winner_score
 * @property int $loser_score
 * @property int $spread
 */
class GameResult extends Model
{
    public $timestamps = false;

    protected static function booted(): void
    {
        $readOnly = fn (): bool => false;

        static::creating($readOnly);
        static::updating($readOnly);
        static::deleting($readOnly);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date'         => 'date',
            'winner_score' => 'integer',
            'loser_score'  => 'integer',
            'spread'       => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function winner(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'winner_id');
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function loser(): BelongsTo
    {
        return $this->belongsTo(Player::class, 'loser_id');
    }

    /**
     * @param  Builder<GameResult>  $query
     */
    #[Scope]
    protected function inYear(Builder $query, int $year): void
    {
        $query->whereBetween('date', ["{$year}-01-01", "{$year}-12-31"]);
    }
}
