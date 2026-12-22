<?php

namespace App\Models;

use App\Models\Concerns\FiltersByYear;
use Carbon\CarbonInterface;
use Database\Factories\BingoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Words are stored in lower case and displayed in upper case.
 *
 * @property CarbonInterface $date
 */
#[Fillable(['date', 'player_id', 'word', 'score', 'is_valid'])]
class Bingo extends Model
{
    use FiltersByYear;

    /** @use HasFactory<BingoFactory> */
    use HasFactory;

    /** The lowest score a bingo can have: seven tiles plus the 50-point bonus. */
    public const MINIMUM_SCORE = 55;

    /** The highest score a bingo can have. */
    public const MAXIMUM_SCORE = 1000;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date'     => 'date',
            'score'    => 'integer',
            'is_valid' => 'boolean',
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
     * @return Attribute<string, string>
     */
    protected function word(): Attribute
    {
        return Attribute::make(
            get: fn (string $value): string => mb_strtoupper($value),
            set: fn (string $value): string => mb_strtolower(trim($value)),
        );
    }

    /**
     * Order by score, highest first, with bingos that have no score last. Callers add their own tie-breaker.
     *
     * @param  Builder<Bingo>  $query
     */
    #[Scope]
    protected function highestScoreFirst(Builder $query): void
    {
        $query->orderByRaw('score desc nulls last');
    }

    /**
     * Whether the word is in the word list that was in effect on the bingo's date (or the given list).
     */
    public function determineValidity(?WordList $list = null): bool
    {
        return Word::query()
            ->inList($list ?? WordList::effectiveOn($this->date))
            ->where('word', mb_strtolower($this->word))
            ->exists();
    }

    public function wordAndScore(): string
    {
        return $this->score === null ? $this->word : "{$this->word} ({$this->score})";
    }
}
