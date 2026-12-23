<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\WordListFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * A complete dictionary. Every list holds all of its own words, so lists are never layered.
 *
 * @property CarbonInterface|null $effective_date
 */
#[Fillable(['id', 'effective_date'])]
class WordList extends Model
{
    /** @use HasFactory<WordListFactory> */
    use HasFactory;

    #[\Override]
    public $incrementing = false;

    #[\Override]
    protected $keyType = 'string';

    #[\Override]
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
        ];
    }

    /**
     * @return HasMany<Word, $this>
     */
    public function words(): HasMany
    {
        return $this->hasMany(Word::class);
    }

    /**
     * The list in force on the given date: the dated list with the latest effective date on
     * or before it, or the earliest dated list if the date precedes them all.
     *
     * @throws RuntimeException when no list has an effective date.
     */
    public static function effectiveOn(CarbonInterface $date): self
    {
        $list = self::query()
            ->whereNotNull('effective_date')
            ->where('effective_date', '<=', $date->toDateString())
            ->orderByDesc('effective_date')
            ->first()
            ?? self::query()->whereNotNull('effective_date')->orderBy('effective_date')->first();

        return $list ?? throw new RuntimeException(
            'No word list has an effective date. Set word_lists.effective_date first.'
        );
    }

    /**
     * Whether the list is the one in force on the given date: the dated list with the latest
     * effective date on or before it.
     */
    public function isInEffect(?CarbonInterface $date = null): bool
    {
        $date ??= today();

        if ($this->effective_date === null || $this->effective_date->gt($date)) {
            return false;
        }

        return ! self::query()
            ->where('id', '!=', $this->id)
            ->where('effective_date', '>', $this->effective_date->toDateString())
            ->where('effective_date', '<=', $date->toDateString())
            ->exists();
    }

    /**
     * A list can be deleted until it has been in effect for a month: one that has not taken effect
     * yet (or has no date), or the one in effect now if it started less than a month ago. A list
     * that has been used for longer, or has been replaced by a newer one, may have been used to
     * judge bingos, so it stays.
     */
    public function canBeDeleted(?CarbonInterface $date = null): bool
    {
        $date ??= today();

        if ($this->effective_date === null || $this->effective_date->gt($date)) {
            return true;
        }

        return $this->isInEffect($date) && $this->effective_date->gte($date->toImmutable()->subMonth());
    }

    public static function current(): self
    {
        return self::effectiveOn(now());
    }
}
