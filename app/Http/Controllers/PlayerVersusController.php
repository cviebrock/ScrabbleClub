<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Models\Game;
use App\Models\Player;
use Illuminate\Contracts\View\View;

class PlayerVersusController extends Controller
{
    /**
     * An HTML fragment with the head-to-head record of two players, loaded into the player page.
     */
    public function __invoke(Player $player, Player $opponent, StatisticsRequest $request): View
    {
        $games = Game::query()
            ->with(['player', 'opponent'])
            ->where('player_id', $player->id)
            ->where('opponent_id', $opponent->id)
            ->when($request->year(), fn ($query, int $year) => $query->inYear($year))
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        $wins = $games->where('spread', '>', 0)->count();
        $ties = $games->where('spread', 0)->count();
        $played = $games->count();

        return view('players.versus', [
            'games'          => $games,
            'played'         => $played,
            'wins'           => $wins,
            'ties'           => $ties,
            'losses'         => $played - $wins - $ties,
            'averageScore'   => $played ? round($games->avg('player_score')) : null,
            'averageAgainst' => $played ? round($games->avg('opponent_score')) : null,
            'averageSpread'  => $played ? round($games->avg('spread')) : null,
        ]);
    }
}
