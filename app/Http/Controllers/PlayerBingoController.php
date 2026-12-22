<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Models\Player;
use App\Queries\PlayerProfile;
use Illuminate\Contracts\View\View;

class PlayerBingoController extends Controller
{
    public function __invoke(Player $player, StatisticsRequest $request): View
    {
        return view('players.bingos', [
            'player' => $player,
            'year'   => $request->year(),
            'bingos' => (new PlayerProfile($player, $request->year()))->bingoList(),
        ]);
    }
}
