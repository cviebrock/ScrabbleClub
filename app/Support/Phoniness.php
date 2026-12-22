<?php

namespace App\Support;

/**
 * How often a player's (or the club's) bingos are phoney, as a percentage of the bingos played. This is the one
 * definition, used by the players table, the player page and the bingo statistics.
 */
final class Phoniness
{
    /**
     * The percentage of bingos that were phoney, or null when no bingos have been played.
     */
    public static function percentage(int $phonies, int $total): ?float
    {
        return $total === 0 ? null : 100 * $phonies / $total;
    }
}
