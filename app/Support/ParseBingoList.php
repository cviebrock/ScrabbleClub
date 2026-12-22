<?php

namespace App\Support;

/**
 * Reads the bingo box on the game entry form: one bingo per line or comma-separated, each a word
 * and (optionally) its score after a space, e.g. "stoned 72, shelter, jumping 110".
 */
class ParseBingoList
{
    /**
     * @return list<array{text: string, word: string|null, score: int|null}> `word` is null when the entry could not be understood.
     */
    public static function parse(?string $list): array
    {
        $entries = [];

        foreach (preg_split('/[,\n\r]+/', (string) $list, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $line) {
            $text = trim($line);

            if ($text === '') {
                continue;
            }

            if (preg_match('/^([A-Za-z]+)(?:\s+(\d+))?$/', $text, $matches) === 1) {
                $entries[] = [
                    'text'  => $text,
                    'word'  => mb_strtolower($matches[1]),
                    'score' => isset($matches[2]) ? (int) $matches[2] : null,
                ];
            } else {
                $entries[] = ['text' => $text, 'word' => null, 'score' => null];
            }
        }

        return $entries;
    }
}
