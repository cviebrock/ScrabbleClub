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
        Schema::create('bingos', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('player_id');
            $table->string('word', 15);
            $table->unsignedSmallInteger('score')->nullable();
            $table->boolean('is_valid');
            $table->timestamps();

            $table->foreign('player_id')->references('id')->on('players');
            $table->index(['date']);
            $table->index('player_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bingos');
    }
};
