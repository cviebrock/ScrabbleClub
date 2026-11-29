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
        Schema::create('resource_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('sort_order');
            $table->boolean('is_private');
            $table->timestamps();
        });


        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('resource_group_id');
            $table->string('title');
            $table->string('description');
            $table->string('url');
            $table->integer('sort_order');
            $table->boolean('is_active');
            $table->timestamps();

            $table->foreign('resource_group_id')->references('id')->on('resource_groups');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('resources');
        Schema::dropIfExists('resource_groups');
    }
};
