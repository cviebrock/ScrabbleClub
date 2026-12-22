<?php

namespace App\Http\Controllers;

use App\Queries\GameNightSummary;
use Illuminate\Contracts\View\View;

class GameNightController extends Controller
{
    public function show(string $date): View
    {
        abort_unless(checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)), 404);

        $summary = new GameNightSummary($date);
        $overall = $summary->overall();

        if ($overall['total_players'] === 0) {
            return view('club.no-games', ['date' => $date]);
        }

        return view('club.summary', [
            'date'    => $date,
            'dates'   => GameNightSummary::dates(),
            'overall' => $overall,
            'ratings' => $summary->ratings()->sortByDesc(fn ($rating): int => (int) $rating->ending_rating - (int) $rating->starting_rating)->values(),
            'bingos'  => $summary->bingos(),
            'games'   => $summary->games(),
        ]);
    }
}
