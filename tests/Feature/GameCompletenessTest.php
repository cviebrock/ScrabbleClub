<?php

namespace Tests\Feature;

use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameCompletenessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_game_is_complete_once_its_other_row_is_matched(): void
    {
        $complete = Game::factory()->matched()->create();
        $incomplete = Game::factory()->create();

        $this->assertTrue($complete->refresh()->isComplete());
        $this->assertFalse($incomplete->isComplete());
    }

    public function test_the_scopes_split_games_into_complete_and_incomplete(): void
    {
        $complete = Game::factory()->matched()->create();
        $incomplete = Game::factory()->create();

        $this->assertContains($complete->id, Game::query()->complete()->pluck('id')->all());
        $this->assertNotContains($incomplete->id, Game::query()->complete()->pluck('id')->all());
        $this->assertSame([$incomplete->id], Game::query()->incomplete()->pluck('id')->all());
    }
}
