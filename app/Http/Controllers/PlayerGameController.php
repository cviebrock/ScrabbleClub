<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Models\Player;
use App\Queries\PlayerProfile;
use Illuminate\Contracts\View\View;

class PlayerGameController extends Controller
{
    public function __invoke(Player $player, StatisticsRequest $request): View
    {
        return view('players.games', [
            'player' => $player,
            'year'   => $request->year(),
            'games'  => (new PlayerProfile($player, $request->year()))->gameList(),
        ]);
    }
}
