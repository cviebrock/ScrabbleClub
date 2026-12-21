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
 */
#[Fillable(['id', 'effective_date'])]
class WordList extends Model
{
    /** @use HasFactory<WordListFactory> */
    use HasFactory;

    public $incrementing = false;

    protected $keyType = 'string';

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

    public static function current(): self
    {
        return self::effectiveOn(now());
    }
}
