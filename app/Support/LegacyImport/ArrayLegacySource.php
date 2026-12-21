<?php

namespace App\Support\LegacyImport;

/**
 * An in-memory source, used by the tests.
 */
class ArrayLegacySource implements LegacySource
{
    /**
     * @param  array<string, list<array<string, mixed>>>  $tables
     */
    public function __construct(private readonly array $tables) {}

    public function rows(string $table): iterable
    {
        return $this->tables[$table] ?? [];
    }

    public function count(string $table): int
    {
        return count($this->tables[$table] ?? []);
    }
}
