<?php

namespace App\Http\Controllers;

use App\Queries\GameNightSummary;
use App\Support\IsoDate;
use Illuminate\Contracts\View\View;

class GameNightController extends Controller
{
    public function show(string $date): View
    {
        abort_unless(IsoDate::parse($date) !== null, 404);

        $summary = new GameNightSummary($date);
        $overall = $summary->overall();

        if ($overall['total_players'] === 0) {
            return view('club.no-games', ['date' => $date]);
        }

        return view('club.summary', [
            'date'    => $date,
            'dates'   => GameNightSummary::dates(),
            'overall' => $overall,
            'ratings' => $summary->ratings(),
            'bingos'  => $summary->bingos(),
            'games'   => $summary->games(),
        ]);
    }
}
