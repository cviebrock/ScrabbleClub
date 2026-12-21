<?php

namespace App\Support\LegacyImport;

use Illuminate\Support\Facades\DB;

class MySqlLegacySource implements LegacySource
{
    public function __construct(private readonly string $connection = 'legacy') {}

    public function rows(string $table): iterable
    {
        foreach (DB::connection($this->connection)->table($table)->orderBy('id')->cursor() as $row) {
            yield (array) $row;
        }
    }

    public function count(string $table): int
    {
        return DB::connection($this->connection)->table($table)->count();
    }

    /**
     * Fail early, with a clear message, if the connection or an expected table is missing.
     *
     * @param  list<string>  $tables
     */
    public function assertReady(array $tables): void
    {
        $connection = DB::connection($this->connection);

        try {
            $connection->getPdo();
        } catch (\Throwable $e) {
            throw new LegacyImportException("Cannot connect to the '{$this->connection}' database: {$e->getMessage()}", previous: $e);
        }

        foreach ($tables as $table) {
            if (! $connection->getSchemaBuilder()->hasTable($table)) {
                throw new LegacyImportException("The legacy database has no '{$table}' table.");
            }
        }
    }
}
