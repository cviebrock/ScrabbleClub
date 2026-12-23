<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Queries\BingoStatistics;
use App\Support\BingoAnalysis;
use Illuminate\Contracts\View\View;

class BingoStatisticsController extends Controller
{
    public function __invoke(StatisticsRequest $request): View
    {
        $statistics = new BingoStatistics($request->year());
        $overall = $statistics->overall();

        if ($overall['total'] === 0) {
            return view('bingos.index', ['year' => $request->year(), 'overall' => $overall]);
        }

        $analysis = $statistics->analysis();
        $frequency = $analysis->letterFrequency();
        $stems = $analysis->stems();

        return view('bingos.index', [
            'year'       => $request->year(),
            'overall'    => $overall,
            'best'       => $statistics->best(),
            'commonest'  => $statistics->commonest(),
            'alphagrams' => $stems[7] ?? [],
            'stems'      => [4 => $stems[4] ?? [], 5 => $stems[5] ?? [], 6 => $stems[6] ?? []],
            'letters'    => [
                'letters'   => array_map(strtoupper(...), array_keys($frequency)),
                'frequency' => array_values($frequency),
                'tiles'     => BingoAnalysis::TILE_DISTRIBUTION,
            ],
            'tails' => $analysis->tails(),
        ]);
    }
}
