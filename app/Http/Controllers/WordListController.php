<?php

namespace App\Http\Controllers;

use App\Models\Word;
use App\Models\WordList;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class WordListController extends Controller
{
    /**
     * Common six-letter stems to bingos.
     *
     * @var list<string>
     */
    private const STEMS = ['tisane', 'retina', 'satire', 'arsine', 'senior'];

    public function index(): View
    {
        return view('word-lists.index', ['stems' => self::STEMS]);
    }

    /**
     * Every word that can be made from the stem plus one more letter, grouped by that letter.
     */
    public function stem(Request $request, string $stem): View
    {
        $request->validate(['list' => ['nullable', 'string', 'exists:word_lists,id']]);

        $list = $request->filled('list') ? WordList::findOrFail($request->string('list')->toString()) : WordList::current();
        $stem = mb_strtolower($stem);

        $wordsByAlphagram = Word::query()
            ->inList($list)
            ->stem($stem)
            ->orderBy('word')
            ->pluck('word', 'id')
            ->groupBy(fn (string $word): string => Word::alphagram($word));

        $rows = collect(range('a', 'z'))->mapWithKeys(fn (string $letter): array => [
            strtoupper($letter) => [
                'alphagram' => Word::alphagram($stem . $letter),
                'words'     => $wordsByAlphagram->get(Word::alphagram($stem . $letter), collect())->values(),
            ],
        ]);

        return view('word-lists.stem', [
            'stem'  => strtoupper($stem),
            'list'  => $list,
            'lists' => WordList::query()->whereNotNull('effective_date')->orderBy('effective_date')->get(),
            'rows'  => $rows,
        ]);
    }
}
