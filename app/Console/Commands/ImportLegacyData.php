<?php

namespace App\Console\Commands;

use App\Support\LegacyImport\ImportReport;
use App\Support\LegacyImport\LegacyImporter;
use App\Support\LegacyImport\LegacyImportException;
use App\Support\LegacyImport\MySqlLegacySource;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Signature('app:import-legacy
    {--dry-run : Do everything, print the report, then roll back}
    {--force : Skip the confirmation prompt}
    {--admins= : Comma-separated old player ids to make administrators (default: config scrabble.legacy_admin_player_ids)}
    {--uploads= : Path to the old storage/uploads directory; referenced files are copied into the private disk}
    {--source=legacy : Name of the database connection holding the old data}')]
#[Description('Replace the players, games, bingos, ratings, news, pages and resources with the data from the old MySQL database')]
class ImportLegacyData extends Command
{
    public function handle(LegacyImporter $importer): int
    {
        $source = new MySqlLegacySource((string) $this->option('source'));
        $dryRun = (bool) $this->option('dry-run');

        if (! $dryRun && ! $this->option('force') && ! $this->confirm('This replaces all players, games, bingos, ratings, news, pages and resources. Continue?')) {
            return self::FAILURE;
        }

        $uploads = $this->option('uploads') ? rtrim((string) $this->option('uploads'), '/') : null;

        if ($uploads !== null && ! is_dir($uploads)) {
            $this->error("The uploads directory '{$uploads}' does not exist.");

            return self::FAILURE;
        }

        try {
            $source->assertReady(LegacyImporter::SOURCE_TABLES);
            $report = $importer->import($source, $this->adminIds(), $dryRun);
        } catch (LegacyImportException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->printReport($report);

        $missing = $this->handleUploads($uploads, $dryRun);

        if ($dryRun) {
            $this->warn('Dry run: nothing was changed.');
        }

        if (! $report->passed()) {
            $this->error('The import failed verification; nothing was saved.');

            return self::FAILURE;
        }

        if ($missing > 0) {
            $this->error("{$missing} uploaded files are missing from the uploads directory.");

            return self::FAILURE;
        }

        $this->info($dryRun ? 'The import would succeed.' : 'The import succeeded.');

        return self::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function adminIds(): array
    {
        $option = $this->option('admins');

        $ids = $option !== null
            ? array_map(intval(...), array_filter(explode(',', (string) $option), fn (string $id): bool => $id !== ''))
            : config('scrabble.legacy_admin_player_ids');

        return array_values($ids);
    }

    private function printReport(ImportReport $report): void
    {
        $this->table(
            ['Table', 'Read', 'Imported', 'Skipped'],
            collect($report->tables())->map(fn (array $counts, string $table): array => [$table, $counts['source'], $counts['imported'], $counts['skipped']])->values()->all(),
        );

        foreach ($report->notes() as $note) {
            $label = $note['expected'] ? 'expected' : $note['kind'];
            $line = "[{$note['table']}] {$label}: {$note['message']}";
            $note['expected'] ? $this->line($line) : $this->warn($line);
        }

        foreach ($report->failures() as $failure) {
            $this->error($failure);
        }
    }

    /**
     * Copies uploaded files for `file://` resources into place (unless a dry run) and returns how many are missing.
     */
    private function handleUploads(?string $uploads, bool $dryRun): int
    {
        if ($uploads === null) {
            return 0;
        }

        $missing = 0;
        $copied = 0;

        $urls = $this->option('dry-run')
            ? DB::connection((string) $this->option('source'))->table('resources')->pluck('url')
            : DB::table('resources')->pluck('url');

        foreach ($urls as $url) {
            if (! str_starts_with($url, 'file://')) {
                continue;
            }

            $token = (string) str($url)->after('file://')->before('/');

            if (! is_file("{$uploads}/{$token}")) {
                $this->warn("Missing upload for resource {$url}");
                $missing++;

                continue;
            }

            if (! $dryRun) {
                Storage::disk('local')->put("resources/{$token}", (string) file_get_contents("{$uploads}/{$token}"));
                $copied++;
            }
        }

        $this->line($dryRun ? 'Uploads checked.' : "Uploads copied: {$copied}.");

        return $missing;
    }
}
