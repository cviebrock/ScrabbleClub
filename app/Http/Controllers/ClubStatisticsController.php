<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Queries\ClubStatistics;
use Illuminate\Contracts\View\View;

class ClubStatisticsController extends Controller
{
    public function __invoke(StatisticsRequest $request): View
    {
        $statistics = new ClubStatistics($request->year());

        return view('club.index', [
            'year' => $request->year(),
            'overall' => $statistics->overall(),
            'attendance' => $statistics->attendance(),
            'records' => $statistics->records(),
            'bingos' => $statistics->bestBingos(),
        ]);
    }
}
