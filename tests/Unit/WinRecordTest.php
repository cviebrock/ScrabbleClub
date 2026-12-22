<?php

namespace Tests\Unit;

use App\Support\WinRecord;
use PHPUnit\Framework\TestCase;

class WinRecordTest extends TestCase
{
    public function test_a_win_is_a_point_and_a_tie_half_a_point(): void
    {
        $this->assertSame(3.5, WinRecord::points(3, 1));
    }

    public function test_the_percentage_counts_ties_as_half_a_win(): void
    {
        $this->assertSame(75.0, WinRecord::percentage(1, 1, 2));
    }

    public function test_a_player_with_no_games_has_a_percentage_of_zero(): void
    {
        $this->assertSame(0.0, WinRecord::percentage(0, 0, 0));
    }
}
