<?php

namespace App\Support\LegacyImport;

/**
 * What the importer read, wrote, skipped and repaired.
 */
class ImportReport
{
    /** @var array<string, array{source: int, imported: int, skipped: int}> */
    private array $tables = [];

    /** @var list<array{table: string, kind: string, message: string, expected: bool}> */
    private array $notes = [];

    /** @var list<string> */
    private array $failures = [];

    public function source(string $table, int $count): void
    {
        $this->tables[$table] = ['source' => $count, 'imported' => 0, 'skipped' => 0];
    }

    public function imported(string $table, int $count = 1): void
    {
        $this->ensure($table);
        $this->tables[$table]['imported'] += $count;
    }

    /**
     * @param  bool  $expected  A known, accepted skip (for example the rating for player 146).
     */
    public function skipped(string $table, string $message, bool $expected = false): void
    {
        $this->ensure($table);
        $this->tables[$table]['skipped']++;
        $this->notes[] = ['table' => $table, 'kind' => 'skipped', 'message' => $message, 'expected' => $expected];
    }

    public function repaired(string $table, string $message): void
    {
        $this->notes[] = ['table' => $table, 'kind' => 'repaired', 'message' => $message, 'expected' => false];
    }

    public function fail(string $message): void
    {
        $this->failures[] = $message;
    }

    /**
     * @return array<string, array{source: int, imported: int, skipped: int}>
     */
    public function tables(): array
    {
        return $this->tables;
    }

    /**
     * @return list<array{table: string, kind: string, message: string, expected: bool}>
     */
    public function notes(): array
    {
        return $this->notes;
    }

    /**
     * @return list<string>
     */
    public function failures(): array
    {
        return $this->failures;
    }

    public function passed(): bool
    {
        return $this->failures === [];
    }

    private function ensure(string $table): void
    {
        $this->tables[$table] ??= ['source' => 0, 'imported' => 0, 'skipped' => 0];
    }
}
