<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlayerRequest;
use App\Models\Player;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class PlayerController extends Controller
{
    public function index(): View
    {
        return view('admin.players.index', [
            'players' => Player::query()->withCount(['games', 'bingos'])->alphabetical()->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.players.form', ['player' => new Player]);
    }

    public function store(PlayerRequest $request): RedirectResponse
    {
        $player = Player::create($request->validated());

        return redirect()->route('admin.players.index')->with('success', "Player “{$player->full_name}” added.");
    }

    public function edit(Player $player): View
    {
        return view('admin.players.form', ['player' => $player]);
    }

    public function update(PlayerRequest $request, Player $player): RedirectResponse
    {
        $player->update($request->validated());

        return redirect()->route('admin.players.index')->with('success', "Player “{$player->full_name}” updated.");
    }

    /**
     * Players with games, bingos or ratings stay: removing them would remove their opponents'
     * results too.
     */
    public function destroy(Player $player): RedirectResponse
    {
        if ($player->games()->exists() || $player->bingos()->exists() || $player->ratings()->exists()) {
            return redirect()->route('admin.players.index')
                ->with('error', "Player “{$player->full_name}” has games, bingos or ratings, so cannot be deleted.");
        }

        $player->delete();

        return redirect()->route('admin.players.index')->with('success', "Player “{$player->full_name}” deleted.");
    }
}
