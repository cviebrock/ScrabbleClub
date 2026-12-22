<?php

namespace App\Support;

/**
 * How a player's wins and ties turn into points and a winning percentage: a win is a point and a tie half a point.
 * This is the one definition, used by the player statistics, the player page and the head-to-head record.
 */
final class WinRecord
{
    public static function points(int $wins, int $ties): float
    {
        return $wins + $ties / 2;
    }

    /**
     * The percentage of games won, counting a tie as half a win. A player with no games has 0.
     */
    public static function percentage(int $wins, int $ties, int $played): float
    {
        return $played === 0 ? 0.0 : 100 * self::points($wins, $ties) / $played;
    }
}
