<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportWordList;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WordListRequest;
use App\Models\Bingo;
use App\Models\Word;
use App\Models\WordList;
use App\Support\DisplayDate;
use App\Support\WordListFile;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Adding a word list takes two steps: the file is checked and summarised first, and nothing
 * changes until the administrator confirms the summary.
 */
class WordListController extends Controller
{
    private const int PENDING_MINUTES = 60;

    public function index(): View
    {
        return view('admin.word-lists.index', [
            'lists' => WordList::query()->withCount('words')->orderByDesc('effective_date')->orderBy('id')->get(),
        ]);
    }

    /**
     * Check the uploaded file and show what loading it would do.
     */
    public function store(WordListRequest $request): RedirectResponse
    {
        $read = WordListFile::read($request->file('file')->getRealPath());

        if ($read['invalidCount'] > 0) {
            $examples = collect($read['invalid'])->take(5)->map(fn (array $bad): string => "line {$bad['line']}: “{$bad['text']}”")->implode('; ');

            return back()->withInput()->withErrors(['file' => "{$read['invalidCount']} " . Str::plural('line', $read['invalidCount'])
                . ' could not be read as a word. Each line must hold one word of letters only, up to ' . WordListFile::MAX_WORD_LENGTH . " letters. For example {$examples}."]);
        }

        if ($read['words'] === []) {
            return back()->withInput()->withErrors(['file' => 'The file does not contain any words.']);
        }

        $token = Str::random(40);
        $path = $request->file('file')->storeAs('word-list-uploads', "{$token}.txt");

        Cache::put("word-list-upload.{$token}", [
            'list'           => $request->validated('list'),
            'effective_date' => $request->validated('effective_date'),
            'path'           => $path,
            'name'           => $request->file('file')->getClientOriginalName(),
        ], now()->addMinutes(self::PENDING_MINUTES));

        return redirect()->route('admin.word-lists.review', $token);
    }

    public function review(string $token, ImportWordList $import): View|RedirectResponse
    {
        $pending = $this->pending($token);

        if ($pending === null) {
            return redirect()->route('admin.word-lists.index')->with('error', 'That upload has expired. Please upload the file again.');
        }

        $read = WordListFile::read(Storage::path($pending['path']));
        $effective = CarbonImmutable::createFromFormat('!Y-m-d', $pending['effective_date']);

        return view('admin.word-lists.review', [
            'token'       => $token,
            'pending'     => $pending,
            'effective'   => $effective,
            'read'        => $read,
            'summary'     => $import->summarize($pending['list'], $effective, $read['words']),
            'laterBingos' => Bingo::query()->where('date', '>=', $effective->toDateString())->count(),
        ]);
    }

    public function confirm(string $token, ImportWordList $import): RedirectResponse
    {
        $pending = $this->pending($token);

        if ($pending === null) {
            return redirect()->route('admin.word-lists.index')->with('error', 'That upload has expired. Please upload the file again.');
        }

        set_time_limit(0);

        $read = WordListFile::read(Storage::path($pending['path']));
        $effective = CarbonImmutable::createFromFormat('!Y-m-d', $pending['effective_date']);
        $summary = $import->summarize($pending['list'], $effective, $read['words']);

        $list = WordList::query()->firstOrNew(['id' => $pending['list']]);
        $list->effective_date = $effective;
        $list->save();

        $import->handle($list, $read['words']);
        $this->discard($token, $pending);

        return redirect()->route('admin.word-lists.index')->with('success', sprintf(
            'Word list %s loaded: %s words (%s added, %s removed). It takes effect on %s.',
            $list->id,
            Number::format($summary['total']),
            Number::format($summary['added']),
            Number::format($summary['removed']),
            DisplayDate::format($effective),
        ));
    }

    /**
     * Removes the list and its words.
     */
    public function destroy(WordList $wordList): RedirectResponse
    {
        if (! $wordList->canBeDeleted()) {
            return redirect()->route('admin.word-lists.index')
                ->with('error', "Word list {$wordList->id} has been in effect for more than a month, or has been replaced, so it cannot be deleted.");
        }

        DB::transaction(function () use ($wordList): void {
            Word::query()->where('word_list_id', $wordList->id)->delete();
            $wordList->delete();
        });

        return redirect()->route('admin.word-lists.index')->with('success', "Word list {$wordList->id} deleted.");
    }

    public function cancel(string $token): RedirectResponse
    {
        $pending = $this->pending($token);

        if ($pending !== null) {
            $this->discard($token, $pending);
        }

        return redirect()->route('admin.word-lists.index')->with('success', 'Upload discarded. Nothing was changed.');
    }

    /**
     * @return array{list: string, effective_date: string, path: string, name: string}|null
     */
    private function pending(string $token): ?array
    {
        $pending = Cache::get("word-list-upload.{$token}");

        if (! is_array($pending) || ! is_string($pending['path'] ?? null) || ! Storage::exists($pending['path'])) {
            return null;
        }

        return [
            'list'           => (string) $pending['list'],
            'effective_date' => (string) $pending['effective_date'],
            'path'           => $pending['path'],
            'name'           => (string) $pending['name'],
        ];
    }

    /**
     * @param  array{path: string}  $pending
     */
    private function discard(string $token, array $pending): void
    {
        Storage::delete($pending['path']);
        Cache::forget("word-list-upload.{$token}");
    }
}
