<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Models\Player;
use App\Queries\PlayerProfile;
use Illuminate\Contracts\View\View;

class PlayerRatingController extends Controller
{
    public function __invoke(Player $player, StatisticsRequest $request): View
    {
        return view('players.ratings', [
            'player'  => $player,
            'year'    => $request->year(),
            'ratings' => (new PlayerProfile($player, $request->year()))->ratings(),
        ]);
    }
}
