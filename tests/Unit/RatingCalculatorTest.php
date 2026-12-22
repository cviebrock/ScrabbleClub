<?php

namespace Tests\Unit;

use App\Support\RatingCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RatingCalculatorTest extends TestCase
{
    /**
     * @return array<string, array{int, int, int}>
     */
    public static function kFactors(): array
    {
        return [
            'new and low'          => [0, 1000, 30],
            'new, just under 1800' => [49, 1799, 30],
            'new, 1800'            => [49, 1800, 24],
            'new, just under 2000' => [10, 1999, 24],
            'new and 2000'         => [10, 2000, 15],
            'experienced and low'  => [50, 1799, 20],
            'experienced, 1800'    => [50, 1800, 16],
            'experienced, 2000'    => [500, 2000, 10],
        ];
    }

    #[DataProvider('kFactors')]
    public function test_k_factor_depends_on_experience_and_rating(int $completeGames, int $rating, int $expected): void
    {
        $this->assertSame($expected, RatingCalculator::kFactor($completeGames, $rating));
    }

    public function test_a_player_who_wins_as_often_as_expected_keeps_their_rating(): void
    {
        $result = RatingCalculator::calculate(1500, 30, 4, 2.0, 0, 6000);

        $this->assertSame(1500, $result['ending_rating']);
        $this->assertSame(1500, $result['performance_rating']);
        $this->assertEqualsWithDelta(2.0, $result['expected_wins'], 0.0001);
    }

    public function test_winning_every_game_against_stronger_opponents_raises_the_rating(): void
    {
        $result = RatingCalculator::calculate(1000, 30, 3, 3.0, 3, 3 * 1400);

        $this->assertEqualsWithDelta(3 / (1 + 10 ** 1), $result['expected_wins'], 0.0001);
        $this->assertSame(1000 + (int) round(30 * (3 - 3 / 11)), $result['ending_rating']);
        $this->assertSame(1800, $result['performance_rating']);
        $this->assertSame(1000, $result['starting_rating']);
        $this->assertSame(30, $result['k_factor']);
    }

    public function test_a_tie_counts_half_a_win_and_nothing_towards_plus_minus(): void
    {
        $result = RatingCalculator::calculate(1200, 30, 2, 1.0, 0, 2400);

        $this->assertSame(1200, $result['performance_rating']);
        $this->assertSame(1200, $result['ending_rating']);
    }
}
