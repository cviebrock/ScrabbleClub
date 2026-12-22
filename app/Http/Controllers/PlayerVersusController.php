<?php

namespace App\Http\Controllers;

use App\Http\Requests\StatisticsRequest;
use App\Models\Game;
use App\Models\Player;
use App\Support\WinRecord;
use Illuminate\Contracts\View\View;

class PlayerVersusController extends Controller
{
    /**
     * An HTML fragment with the head-to-head record of two players, loaded into the player page.
     */
    public function __invoke(Player $player, Player $opponent, StatisticsRequest $request): View
    {
        $games = Game::query()
            ->where('player_id', $player->id)
            ->where('opponent_id', $opponent->id)
            ->when($request->year(), fn ($query, int $year) => $query->inYear($year));

        $record = (clone $games)->withRecordTotals()->toBase()->first();
        $played = (int) $record->games_played;

        return view('players.versus', [
            'games'          => $games->with(['player', 'opponent'])->orderByDesc('date')->orderByDesc('id')->get(),
            'played'         => $played,
            'wins'           => (int) $record->wins,
            'ties'           => (int) $record->ties,
            'losses'         => (int) $record->losses,
            'points'         => WinRecord::points((int) $record->wins, (int) $record->ties),
            'winPercentage'  => WinRecord::percentage((int) $record->wins, (int) $record->ties, $played),
            'averageScore'   => $played ? (int) $record->average_score : null,
            'averageAgainst' => $played ? (int) $record->average_opponent_score : null,
            'averageSpread'  => $played ? (int) $record->average_spread : null,
        ]);
    }
}
