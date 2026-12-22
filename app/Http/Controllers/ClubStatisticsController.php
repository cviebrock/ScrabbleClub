<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Queries\ClubStatistics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class ClubStatisticsController extends Controller
{
    public function __invoke(StatisticsRequest $request): View|RedirectResponse
    {
        if ($request->route('year') === null && $request->filled('year')) {
            return redirect()->route('club', $request->year(), 301);
        }

        $statistics = new ClubStatistics($request->year());

        return view('club.index', [
            'year'       => $request->year(),
            'overall'    => $statistics->overall(),
            'attendance' => $statistics->attendance(),
            'records'    => $statistics->records(),
            'bingos'     => $statistics->bestBingos(),
        ]);
    }
}
