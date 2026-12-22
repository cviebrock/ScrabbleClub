<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Each complete game is stored twice, once from each player's point of view. This view has one row per
     * game: the winner's row, or for a tie the row of the higher player id. `id` is that row's games.id.
     */
    public function up(): void
    {
        DB::statement('
            create view game_results as
            select
                id,
                date,
                player_id as winner_id,
                opponent_id as loser_id,
                player_score as winner_score,
                opponent_score as loser_score,
                spread
            from games
            where matching_game_id is not null
                and (spread > 0 or (spread = 0 and player_id > opponent_id))
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('drop view if exists game_results');
    }
};
