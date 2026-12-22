<?php

namespace App\Console\Commands;

use App\Actions\ImportWordList;
use App\Models\WordList;
use App\Support\WordListFile;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:import-words
    {list : The word list id, for example nwl2020}
    {file? : A text file with one word per line (any case)}
    {--effective= : The date (YYYY-MM-DD) from which the list is in effect}
    {--replace : Remove words from the list that are not in the file}')]
#[Description('Load a complete dictionary into a word list, and/or set when the list takes effect')]
class ImportWords extends Command
{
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
        $read = WordListFile::read($file);

        $result = app(ImportWordList::class)->handle($list, $read['words'], removeMissing: (bool) $this->option('replace'));

        $this->info("Word list {$list->id}: {$result['loaded']} words loaded" . ($read['invalidCount'] > 0 ? ", {$read['invalidCount']} lines skipped as not letters-only or too long" : '') . '.');

        if ($this->option('replace')) {
            $this->info("{$result['removed']} words that were not in the file were removed.");
        }
    }

    private function isDate(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && checkdate((int) substr($value, 5, 2), (int) substr($value, 8, 2), (int) substr($value, 0, 4));
    }
}
