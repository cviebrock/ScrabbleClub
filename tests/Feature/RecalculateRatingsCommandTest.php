<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Rating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecalculateRatingsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_recalculates_every_night_by_default(): void
    {
        Game::factory()->matched()->create(['date' => '2026-03-05']);
        Game::factory()->matched()->create(['date' => '2026-03-12']);

        $this->artisanCommand('ratings:recalculate')
            ->expectsOutputToContain('Recalculated ratings for 2 nights')
            ->assertSuccessful();

        $this->assertSame(2, Rating::query()->distinct()->count('date'));
    }

    public function test_it_can_start_from_a_date(): void
    {
        Game::factory()->matched()->create(['date' => '2026-03-05']);
        Game::factory()->matched()->create(['date' => '2026-03-12']);

        $this->artisanCommand('ratings:recalculate', ['--from' => '2026-03-12'])
            ->expectsOutputToContain('Recalculated ratings for 1 nights')
            ->assertSuccessful();

        $this->assertSame(1, Rating::query()->distinct()->count('date'));
    }

    public function test_it_rejects_a_badly_written_date(): void
    {
        $this->artisanCommand('ratings:recalculate', ['--from' => 'March'])->assertFailed();
    }

    public function test_it_has_nothing_to_do_without_games(): void
    {
        $this->artisanCommand('ratings:recalculate')->expectsOutputToContain('nothing to rate')->assertSuccessful();
    }
}
