<?php

namespace Tests\Feature;

use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerSelectScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_for_select_lists_players_by_name_with_only_the_columns_needed(): void
    {
        Player::factory()->create(['firstname' => 'Bob', 'lastname' => 'Brown']);
        Player::factory()->create(['firstname' => 'Ann', 'lastname' => 'Anderson']);

        $players = Player::query()->forSelect()->get();

        $this->assertSame(['Ann Anderson', 'Bob Brown'], $players->pluck('full_name')->all());
        $this->assertEqualsCanonicalizing(['id', 'firstname', 'lastname'], array_keys($players->first()->getAttributes()));
    }
}
