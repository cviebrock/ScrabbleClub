<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BingoRequest;
use App\Models\Bingo;
use App\Models\Player;
use App\Models\WordList;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class BingoController extends Controller
{
    /**
     * A search box; the results come from the `bingo-search` Livewire component.
     */
    public function index(): View
    {
        return view('admin.bingos.index');
    }

    public function edit(Bingo $bingo): View
    {
        return view('admin.bingos.form', [
            'bingo'   => $bingo,
            'players' => Player::query()->alphabetical()->get(['id', 'firstname', 'lastname']),
        ]);
    }

    /**
     * Whether the word is valid is decided by the word list in effect on the bingo's date, so
     * it is worked out again whenever the word or date may have changed.
     */
    public function update(BingoRequest $request, Bingo $bingo): RedirectResponse
    {
        $bingo->fill($request->validated());

        $message = "Bingo “{$bingo->word}” updated.";

        try {
            $list = WordList::effectiveOn($bingo->date);
            $name = mb_strtoupper($list->id);
            $bingo->is_valid = $bingo->determineValidity($list);
            $message .= $bingo->is_valid
                ? " It is a valid bingo according to the {$name} wordlist."
                : " It is not a valid bingo according to the {$name} wordlist, so it counts as a phoney.";
        } catch (RuntimeException) {
            $message .= ' No word list is available, so its validity was left as it was.';
        }

        $bingo->save();

        return redirect()->route('admin.bingos.edit', $bingo)->with('success', $message);
    }

    public function destroy(Bingo $bingo): RedirectResponse
    {
        $bingo->delete();

        return redirect()->route('admin.bingos.index')->with('success', "Bingo “{$bingo->wordAndScore()}” deleted.");
    }
}
