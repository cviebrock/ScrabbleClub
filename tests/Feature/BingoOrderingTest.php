<?php

namespace Tests\Feature;

use App\Models\Bingo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BingoOrderingTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_highest_score_comes_first_and_unscored_bingos_last(): void
    {
        $low = Bingo::factory()->create(['score' => 70]);
        $unscored = Bingo::factory()->create(['score' => null]);
        $high = Bingo::factory()->create(['score' => 95]);

        $this->assertSame([$high->id, $low->id, $unscored->id], Bingo::query()->highestScoreFirst()->pluck('id')->all());
    }
}
