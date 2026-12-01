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
        Schema::create('ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('player_id');
            $table->date('date')->nullable();
            $table->unsignedSmallInteger('starting_rating')->nullable();
            $table->unsignedSmallInteger('games_played')->nullable();
            $table->decimal('games_won', 5, 2)->nullable();
            $table->unsignedSmallInteger('total_opponents_ratings')->nullable();
            $table->unsignedSmallInteger('k_factor')->nullable();
            $table->decimal('expected_wins', 5, 2)->nullable();
            $table->unsignedSmallInteger('performance_rating')->nullable();
            $table->unsignedSmallInteger('ending_rating')->nullable();
            $table->timestamps();

            $table->foreign('player_id')->references('id')->on('players');
            $table->index('date');
            $table->index(['player_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ratings');
    }
};
