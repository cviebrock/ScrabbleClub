<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Reads a calendar date written as YYYY-MM-DD, as used in URLs and command options. Unlike a lenient format
 * parse, a date that does not exist (2024-02-31) is rejected, not rolled over into the next month.
 */
final class IsoDate
{
    /**
     * The date at the start of the day, or null when the value is not a real calendar date in that form.
     */
    public static function parse(string $value): ?CarbonImmutable
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
            return null;
        }

        [, $year, $month, $day] = array_map(intval(...), $parts);

        return checkdate($month, $day, $year) ? CarbonImmutable::create($year, $month, $day, 0, 0, 0) : null;
    }
}
