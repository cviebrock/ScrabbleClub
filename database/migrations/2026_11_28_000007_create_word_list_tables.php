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
        Schema::create('word_lists', function (Blueprint $table) {
            $table->string('id')->primary()->unique();
            $table->date('effective_date')->nullable();
        });

        Schema::create('words', function (Blueprint $table) {
            $table->id();
            $table->string('word_list_id');
            $table->string('word', 16);
            $table->string('alphagram', 16);
            $table->unsignedInteger('playability')->nullable();
            $table->timestamps();

            $table->foreign('word_list_id')->references('id')->on('word_lists');
            $table->unique(['word_list_id', 'word']);
            $table->index(['word_list_id', 'alphagram']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('words');
        Schema::dropIfExists('word_lists');
    }
};
