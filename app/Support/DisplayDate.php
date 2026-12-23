<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The one place that decides how dates are shown to people, as in 02-May-2024. Templates, component attributes and
 * controllers all call `DisplayDate::format()` rather than formatting dates themselves.
 */
final class DisplayDate
{
    public const string FORMAT = 'd-M-Y';

    /**
     * The date as shown to people. A string is read as a date, and null stays null so callers can supply a fallback.
     */
    public static function format(CarbonInterface|string|null $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return ($date instanceof CarbonInterface ? $date : Carbon::parse($date))->format(self::FORMAT);
    }
}
