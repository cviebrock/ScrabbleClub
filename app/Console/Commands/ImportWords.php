<?php

namespace App\Console\Commands;

use App\Models\WordList;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:import-words
    {list : The word list id, for example nwl2020}
    {file? : A text file with one word per line (any case)}
    {--effective= : The date (YYYY-MM-DD) from which the list is in effect}
    {--replace : Remove words from the list that are not in the file}')]
#[Description('Load a complete dictionary into a word list, and/or set when the list takes effect')]
class ImportWords extends Command
{
    private const CHUNK = 2000;

    public function handle(): int
    {
        $file = $this->argument('file');
        $effective = $this->option('effective');

        if ($file === null && $effective === null) {
            $this->error('Give a file to load, a date with --effective, or both.');

            return self::FAILURE;
        }

        if ($effective !== null && ! $this->isDate((string) $effective)) {
            $this->error('--effective must be a date in the form YYYY-MM-DD.');

            return self::FAILURE;
        }

        if ($file !== null && ! is_file((string) $file)) {
            $this->error("The file '{$file}' does not exist.");

            return self::FAILURE;
        }

        $list = WordList::firstOrCreate(['id' => (string) $this->argument('list')]);

        if ($effective !== null) {
            $list->update(['effective_date' => $effective]);
            $this->info("Word list {$list->id} takes effect on {$effective}.");
        }

        if ($file !== null) {
            $this->load($list, (string) $file);
        }

        return self::SUCCESS;
    }

    private function load(WordList $list, string $file): void
    {
        $startedAt = Carbon::now()->startOfSecond();
        $imported = 0;
        $skipped = 0;
        $batch = [];

        $handle = fopen($file, 'r');

        while (($line = fgets($handle)) !== false) {
            $word = mb_strtolower(trim($line));

            if ($word === '') {
                continue;
            }

            if (! preg_match('/^[a-z]{1,16}$/', $word)) {
                $skipped++;

                continue;
            }

            $letters = str_split($word);
            sort($letters);

            $batch[$word] = [
                'word_list_id' => $list->id,
                'word' => $word,
                'alphagram' => implode($letters),
                'created_at' => $startedAt,
                'updated_at' => $startedAt,
            ];

            if (count($batch) >= self::CHUNK) {
                $imported += $this->flush($batch);
            }
        }

        fclose($handle);
        $imported += $this->flush($batch);

        $this->info("Word list {$list->id}: {$imported} words loaded".($skipped > 0 ? ", {$skipped} lines skipped as not letters-only or too long" : '').'.');

        if ($this->option('replace')) {
            $removed = DB::table('words')->where('word_list_id', $list->id)->where('updated_at', '<', $startedAt)->delete();
            $this->info("{$removed} words that were not in the file were removed.");
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $batch
     */
    private function flush(array &$batch): int
    {
        $count = count($batch);

        if ($count > 0) {
            DB::table('words')->upsert(array_values($batch), ['word_list_id', 'word'], ['alphagram', 'updated_at']);
            $batch = [];
        }

        return $count;
    }

    private function isDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
    }
}
