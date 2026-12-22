<?php

namespace App\Actions;

use App\Models\Game;
use Illuminate\Support\Facades\DB;

/**
 * Every game is stored once for each player. Matching links a game with the other player's row
 * of the same game, so that statistics and ratings can tell a game is complete.
 */
class MatchGame
{
    /**
     * Link the game to its mirror row if that has been entered: the same date, the players
     * swapped and the scores swapped, and not yet linked to anything.
     *
     * @return bool Whether the game is now matched.
     */
    public function handle(Game $game): bool
    {
        if ($game->matching_game_id !== null) {
            return true;
        }

        $other = Game::query()
            ->whereKeyNot($game->id)
            ->where('date', $game->date->toDateString())
            ->where('player_id', $game->opponent_id)
            ->where('opponent_id', $game->player_id)
            ->where('player_score', $game->opponent_score)
            ->where('opponent_score', $game->player_score)
            ->whereNull('matching_game_id')
            ->orderBy('id')
            ->first();

        if ($other === null) {
            return false;
        }

        $this->link($game, $other);

        return true;
    }

    /**
     * Create the missing mirror row for an unmatched game and link the two.
     */
    public function createMirror(Game $game): Game
    {
        return DB::transaction(function () use ($game): Game {
            $mirror = Game::create([
                'date'           => $game->date,
                'player_id'      => $game->opponent_id,
                'opponent_id'    => $game->player_id,
                'player_score'   => $game->opponent_score,
                'opponent_score' => $game->player_score,
            ]);

            $this->link($game, $mirror);

            return $mirror;
        });
    }

    private function link(Game $first, Game $second): void
    {
        DB::transaction(function () use ($first, $second): void {
            $first->update(['matching_game_id' => $second->id]);
            $second->update(['matching_game_id' => $first->id]);
        });
    }
}
