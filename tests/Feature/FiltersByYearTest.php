<?php

namespace Tests\Feature;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\GameResult;
use App\Models\Rating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FiltersByYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_year_bounds_are_the_first_and_last_day(): void
    {
        $this->assertSame(['2024-01-01', '2024-12-31'], Game::yearBounds(2024));
    }

    public function test_in_year_includes_both_ends_of_the_year_on_every_dated_model(): void
    {
        foreach (['2023-12-31', '2024-01-01', '2024-12-31', '2025-01-01'] as $date) {
            Game::factory()->matched()->create(['date' => $date]);
            Bingo::factory()->create(['date' => $date]);
            Rating::factory()->create(['date' => $date]);
        }

        $this->assertSame(4, Game::query()->inYear(2024)->count());
        $this->assertSame(2, GameResult::query()->inYear(2024)->count());
        $this->assertSame(2, Bingo::query()->inYear(2024)->count());
        $this->assertSame(2, Rating::query()->inYear(2024)->count());
    }
}
