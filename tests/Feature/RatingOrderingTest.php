<?php

namespace Tests\Feature;

use App\Models\Rating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RatingOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_biggest_gain_comes_first_then_best_performance_with_unrated_rows_last(): void
    {
        $small = Rating::factory()->create(['starting_rating' => 1000, 'ending_rating' => 1005, 'performance_rating' => 1100]);
        $bigLow = Rating::factory()->create(['starting_rating' => 1000, 'ending_rating' => 1020, 'performance_rating' => 1050]);
        $bigHigh = Rating::factory()->create(['starting_rating' => 1000, 'ending_rating' => 1020, 'performance_rating' => 1200]);
        $unrated = Rating::factory()->create(['starting_rating' => null, 'ending_rating' => null, 'performance_rating' => 1900]);

        $this->assertSame(
            [$bigHigh->id, $bigLow->id, $small->id, $unrated->id],
            Rating::query()->biggestGainFirst()->pluck('id')->all(),
        );
    }
}
