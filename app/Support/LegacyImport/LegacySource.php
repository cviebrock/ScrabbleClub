<?php

namespace App\Support\LegacyImport;

/**
 * Where the old (Laravel 3, MySQL) data is read from.
 */
interface LegacySource
{
    /**
     * Every row of an old table as a column => value array, in primary key order.
     *
     * @return iterable<int, array<string, mixed>>
     */
    public function rows(string $table): iterable;

    public function count(string $table): int;
}
