<?php

namespace Tests\Unit;

use App\Support\ParseBingoList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ParseBingoListTest extends TestCase
{
    /**
     * @return array<string, array{string|null, list<array{text: string, word: string|null, score: int|null}>}>
     */
    public static function lists(): array
    {
        return [
            'nothing'                          => [null, []],
            'blank'                            => ["  \n , \n", []],
            'a word on its own'                => ['Stoned', [['text' => 'Stoned', 'word' => 'stoned', 'score' => null]]],
            'a word and a score'               => ['stoned 72', [['text' => 'stoned 72', 'word' => 'stoned', 'score' => 72]]],
            'a dash is not a separator'        => ['shelter-68', [['text' => 'shelter-68', 'word' => null, 'score' => null]]],
            'a spaced dash is not a separator' => ['STONED - 72', [['text' => 'STONED - 72', 'word' => null, 'score' => null]]],
            'commas and lines'                 => ["stoned 72, shelter\r\nplanet   68,", [
                ['text' => 'stoned 72', 'word' => 'stoned', 'score' => 72],
                ['text' => 'shelter', 'word' => 'shelter', 'score' => null],
                ['text' => 'planet   68', 'word' => 'planet', 'score' => 68],
            ]],
            'a mix of scored and unscored' => ['stoned 72, shelter, jumping 110', [
                ['text' => 'stoned 72', 'word' => 'stoned', 'score' => 72],
                ['text' => 'shelter', 'word' => 'shelter', 'score' => null],
                ['text' => 'jumping 110', 'word' => 'jumping', 'score' => 110],
            ]],
            'something that is not a bingo' => ['stoned 72 extra, 123', [
                ['text' => 'stoned 72 extra', 'word' => null, 'score' => null],
                ['text' => '123', 'word' => null, 'score' => null],
            ]],
        ];
    }

    /**
     * @param  list<array{text: string, word: string|null, score: int|null}>  $expected
     */
    #[DataProvider('lists')]
    public function test_it_reads_bingos(?string $list, array $expected): void
    {
        $this->assertSame($expected, ParseBingoList::parse($list));
    }
}
