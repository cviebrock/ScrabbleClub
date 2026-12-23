<?php

namespace App\Actions;

use App\Models\Word;
use App\Models\WordList;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Loads a complete dictionary into a word list. Every list holds all of its own words, so
 * "new" and "removed" words are always measured against another complete list.
 */
class ImportWordList
{
    private const int CHUNK = 2000;

    /**
     * What loading the words would change, compared with the list they replace (the list itself if
     * it already exists, otherwise the list in effect just before the new list's date).
     *
     * @param  list<string>  $words  Lower case, unique.
     * @return array{total: int, added: int, removed: int, baseline: ?string, replacesExisting: bool}
     */
    public function summarize(string $listId, CarbonInterface $effective, array $words): array
    {
        $baseline = $this->baseline($listId, $effective);

        if ($baseline === null) {
            return ['total' => count($words), 'added' => count($words), 'removed' => 0, 'baseline' => null, 'replacesExisting' => false];
        }

        $before = $this->wordsIn($baseline);
        $after = array_flip($words);

        return [
            'total'            => count($words),
            'added'            => count(array_diff_key($after, $before)),
            'removed'          => count(array_diff_key($before, $after)),
            'baseline'         => $baseline->id,
            'replacesExisting' => $baseline->id === $listId,
        ];
    }

    /**
     * Make the list hold exactly these words (when `$removeMissing`) or add them to what it has.
     *
     * @param  list<string>  $words  Lower case, unique.
     * @return array{loaded: int, removed: int}
     */
    public function handle(WordList $list, array $words, bool $removeMissing = true): array
    {
        return DB::transaction(function () use ($list, $words, $removeMissing): array {
            $removed = 0;

            if ($removeMissing) {
                $missing = array_keys(array_diff_key($this->wordsIn($list), array_flip($words)));

                foreach (array_chunk($missing, self::CHUNK) as $chunk) {
                    $removed += Word::query()->where('word_list_id', $list->id)->whereIn('word', $chunk)->delete();
                }
            }

            $now = now()->startOfSecond();

            foreach (array_chunk($words, self::CHUNK) as $chunk) {
                DB::table('words')->upsert(array_map(fn (string $word): array => [
                    'word_list_id' => $list->id,
                    'word'         => $word,
                    'alphagram'    => $this->alphagram($word),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ], $chunk), ['word_list_id', 'word'], ['alphagram', 'updated_at']);
            }

            return ['loaded' => count($words), 'removed' => $removed];
        });
    }

    private function baseline(string $listId, CarbonInterface $effective): ?WordList
    {
        $existing = WordList::query()->find($listId);

        if ($existing !== null) {
            return $existing;
        }

        $others = fn () => WordList::query()->whereNotNull('effective_date');

        return $others()->where('effective_date', '<=', $effective->toDateString())->orderByDesc('effective_date')->first()
            ?? $others()->orderBy('effective_date')->first();
    }

    /**
     * @return array<string, int>
     */
    private function wordsIn(WordList $list): array
    {
        return array_flip(Word::query()->where('word_list_id', $list->id)->pluck('word')->all());
    }

    private function alphagram(string $word): string
    {
        $letters = str_split($word);
        sort($letters);

        return implode('', $letters);
    }
}
