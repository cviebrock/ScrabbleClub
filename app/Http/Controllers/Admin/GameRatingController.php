<?php

namespace App\Http\Controllers\Admin;

use App\Actions\UpdateRatingsForDate;
use App\Http\Controllers\Controller;
use App\Models\Game;
use App\Models\Rating;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class GameRatingController extends Controller
{
    public function show(string $date): View
    {
        $night = $this->night($date);

        return view('admin.games.ratings', [
            'date'           => $night,
            'ratings'        => Rating::query()->with('player')->whereDate('date', $night)->get()->sortByDesc('delta')->values(),
            'unmatchedGames' => Game::query()->whereDate('date', $night)->whereNull('matching_game_id')->count(),
        ]);
    }

    /**
     * Ratings carry over from one night to the next, so this rebuilds the night and every night after it.
     */
    public function update(UpdateRatingsForDate $updateRatings, string $date): RedirectResponse
    {
        $nights = $updateRatings->handle($this->night($date));

        $message = $nights === 1
            ? 'Ratings recalculated for this night.'
            : "Ratings recalculated for this night and the {$nights} nights from it onwards.";

        return redirect()->route('admin.games.ratings', $date)->with('success', $message);
    }

    private function night(string $date): CarbonImmutable
    {
        $night = CarbonImmutable::createFromFormat('!Y-m-d', $date);

        return $night instanceof CarbonImmutable ? $night : abort(404);
    }
}
