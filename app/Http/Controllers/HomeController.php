<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Page;
use App\Queries\GameNightSummary;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $date = GameNightSummary::latestDate();
        $night = $date === null ? null : new GameNightSummary($date);

        return view('home', [
            'page'                  => Page::home(),
            'night'                 => $night,
            'nightOverall'          => $night?->overall(),
            'nightBingos'           => $night?->bingos(),
            'nightHighScores'       => $night?->highScores(),
            'nightBestPerformances' => $night?->bestPerformances(),
            'news'                  => News::query()->active()->latest('date')->latest('id')->limit(3)->get(),
        ]);
    }
}
