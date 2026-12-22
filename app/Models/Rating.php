<?php

namespace App\Models;

use App\Models\Concerns\FiltersByYear;
use Carbon\CarbonInterface;
use Database\Factories\RatingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per player per rated night. The Elo calculation itself lives in an action.
 *
 * @property-read int $delta
 * @property-read string $delta_label
 * @property CarbonInterface|null $date
 */
#[Fillable([
    'player_id', 'date', 'starting_rating', 'games_played', 'games_won', 'total_opponents_ratings',
    'k_factor', 'expected_wins', 'performance_rating', 'ending_rating',
])]
class Rating extends Model
{
    use FiltersByYear;

    /** @use HasFactory<RatingFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date'          => 'date',
            'games_won'     => 'decimal:2',
            'expected_wins' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Player, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    /**
     * Order by the biggest rating gain, then the best performance rating. Rows with no rating come last. This is
     * the SQL form of the `delta` attribute, and the one ordering for a night's ratings.
     *
     * @param  Builder<Rating>  $query
     */
    #[Scope]
    protected function biggestGainFirst(Builder $query): void
    {
        $query
            ->orderByRaw('(ending_rating::int - starting_rating::int) desc nulls last')
            ->orderByRaw('performance_rating desc nulls last');
    }

    /**
     * @return Attribute<int, never>
     */
    protected function delta(): Attribute
    {
        return Attribute::get(fn (): int => (int) $this->ending_rating - (int) $this->starting_rating);
    }

    /**
     * The rating change as shown to people, always with its sign: +15, -8 or +0.
     *
     * @return Attribute<string, never>
     */
    protected function deltaLabel(): Attribute
    {
        return Attribute::get(fn (): string => self::signed($this->delta));
    }

    private static function signed(int $change): string
    {
        return sprintf('%+d', $change);
    }
}
