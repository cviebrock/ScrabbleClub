<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Models with a `date` column that can be narrowed to one calendar year. This is the one definition of what
 * a year is: use `inYear()` on a model query, or `yearBounds()` where only a plain query builder is available.
 */
trait FiltersByYear
{
    /**
     * The first and last day of the year.
     *
     * @return array{0: string, 1: string}
     */
    public static function yearBounds(int $year): array
    {
        return ["{$year}-01-01", "{$year}-12-31"];
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function inYear(Builder $query, int $year): void
    {
        $query->whereBetween('date', self::yearBounds($year));
    }
}
