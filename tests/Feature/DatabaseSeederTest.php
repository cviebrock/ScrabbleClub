<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Player;
use App\Models\WordList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_development_seeders_run(): void
    {
        $this->seed();

        $this->assertSame(12, Player::count());
        $this->assertSame(0, Game::whereNull('matching_game_id')->count());
        $this->assertSame('wow24', WordList::current()->id);
    }
}
