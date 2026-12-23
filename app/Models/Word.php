<?php

namespace App\Models;

use Database\Factories\WordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['word_list_id', 'word', 'alphagram'])]
class Word extends Model
{
    /** @use HasFactory<WordFactory> */
    use HasFactory;

    /**
     * Common six-letter stems to bingos.
     *
     * @var list<string>
     */
    public const COMMON_STEMS = ['tisane', 'retina', 'satire', 'arsine', 'senior'];

    /**
     * The word's letters in alphabetical order, in lower case.
     */
    public static function alphagram(string $word): string
    {
        $letters = mb_str_split(mb_strtolower($word));
        sort($letters);

        return implode('', $letters);
    }

    /**
     * @return BelongsTo<WordList, $this>
     */
    public function wordList(): BelongsTo
    {
        return $this->belongsTo(WordList::class);
    }

    /**
     * @param  Builder<Word>  $query
     */
    #[Scope]
    protected function inList(Builder $query, WordList $list): void
    {
        $query->where('word_list_id', $list->getKey());
    }

    /**
     * Words made by adding one letter to the stem.
     *
     * @param  Builder<Word>  $query
     */
    #[Scope]
    protected function stem(Builder $query, string $stem): void
    {
        $query->whereIn(
            'alphagram',
            array_map(fn (string $letter): string => self::alphagram($stem . $letter), range('a', 'z')),
        );
    }
}
