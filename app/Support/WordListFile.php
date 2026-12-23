<?php

namespace App\Support;

use RuntimeException;

/**
 * Reads a word list file: one word per line, letters only, any case, any line endings.
 */
class WordListFile
{
    public const MAX_WORD_LENGTH = 16;

    /**
     * @return array{words: list<string>, invalid: list<array{line: int, text: string}>, invalidCount: int, duplicates: int}
     *                                                                                                                       `words` are lower case and unique; `invalid` holds at most the first ten bad lines.
     */
    public static function read(string $path): array
    {
        $words = [];
        $invalid = [];
        $invalidCount = 0;
        $duplicates = 0;
        $line = 0;

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException("Unable to read the word list at {$path}.");
        }

        while (($text = fgets($handle)) !== false) {
            $line++;

            if ($line === 1) {
                $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
            }

            $word = trim($text);

            if ($word === '') {
                continue;
            }

            if (preg_match('/^[A-Za-z]{1,' . self::MAX_WORD_LENGTH . '}$/', $word) !== 1) {
                $invalidCount++;

                if (count($invalid) < 10) {
                    $invalid[] = ['line' => $line, 'text' => mb_strimwidth($word, 0, 40, '…')];
                }

                continue;
            }

            $word = strtolower($word);

            if (isset($words[$word])) {
                $duplicates++;

                continue;
            }

            $words[$word] = true;
        }

        fclose($handle);

        return [
            'words'        => array_map(strval(...), array_keys($words)),
            'invalid'      => $invalid,
            'invalidCount' => $invalidCount,
            'duplicates'   => $duplicates,
        ];
    }
}
