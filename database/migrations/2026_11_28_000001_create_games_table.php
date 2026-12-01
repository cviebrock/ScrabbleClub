<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('games', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('player_id');
            $table->foreignId('opponent_id');
            $table->unsignedSmallInteger('player_score');
            $table->unsignedSmallInteger('opponent_score');
            $table->smallInteger('spread');
            $table->foreignId('matching_game_id')->nullable();
            $table->timestamps();

            $table->foreign('player_id')->references('id')->on('players');
            $table->foreign('opponent_id')->references('id')->on('players');
            $table->foreign('matching_game_id')->references('id')->on('games');

            $table->index('date');
            $table->index(['player_id', 'date']);
            $table->index('opponent_id');
            $table->index('matching_game_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
