<?php

namespace App\Support;

use App\Models\Word;

/**
 * Letter, alphagram, stem and ending statistics over a set of bingos. It works on plain
 * word/score pairs, so it can be tested without a database.
 */
class BingoAnalysis
{
    /** The share of each letter in a standard 100-tile English bag, A to Z. */
    public const TILE_DISTRIBUTION = [9, 2, 2, 4, 12, 2, 3, 2, 9, 1, 1, 4, 2, 6, 8, 2, 1, 6, 4, 6, 4, 2, 2, 1, 2, 1];

    private const array COLORS = [
        [69, 114, 167], [170, 70, 67], [137, 165, 78], [128, 105, 155], [61, 150, 174],
        [219, 132, 61], [146, 168, 205], [164, 125, 124], [181, 202, 146],
    ];

    /** @var list<array{string, int|null}> */
    private array $bingos = [];

    /**
     * @param  iterable<array{0: string, 1: int|null}>  $bingos  [word, score] pairs.
     */
    public function __construct(iterable $bingos)
    {
        foreach ($bingos as [$word, $score]) {
            $this->bingos[] = [mb_strtolower($word), $score ? (int) $score : null];
        }
    }

    public function count(): int
    {
        return count($this->bingos);
    }

    /**
     * The percentage of all bingo letters that each letter makes up, keyed a to z.
     *
     * @return array<string, float>
     */
    public function letterFrequency(): array
    {
        $counts = array_fill_keys(range('a', 'z'), 0);

        foreach ($this->bingos as [$word]) {
            foreach (array_count_values(str_split($word)) as $letter => $times) {
                if (isset($counts[$letter])) {
                    $counts[$letter] += $times;
                }
            }
        }

        $sum = array_sum($counts);

        return array_map(fn (int $times): float => $sum === 0 ? 0.0 : round(100 * $times / $sum, 2), $counts);
    }

    /**
     * The most played alphagrams, with how often they were played and their average score.
     *
     * @return list<object{word: string, count: int, score: int, scored: int, average_score: int}>
     */
    public function alphagrams(int $limit = 15): array
    {
        $groups = [];

        foreach ($this->bingos as [$word, $score]) {
            $alphagram = Word::alphagram($word);
            $groups[$alphagram] ??= (object) ['word' => $alphagram, 'count' => 0, 'score' => 0, 'scored' => 0];
            $groups[$alphagram]->count++;

            if ($score !== null) {
                $groups[$alphagram]->score += $score;
                $groups[$alphagram]->scored++;
            }
        }

        return array_slice($this->ranked($groups), 0, $limit);
    }

    /**
     * The letter combinations of the given sizes found inside the most played alphagrams,
     * grouped by size, each group ranked by how often it was played.
     *
     * @return array<int, list<object{word: string, count: int, score: int, scored: int, average_score: int}>>
     */
    public function stems(int $min = 4, int $max = 7, int $alphagrams = 15, int $limit = 15): array
    {
        $groups = [];

        foreach ($this->alphagrams($alphagrams) as $alphagram) {
            foreach (self::subsets($alphagram->word, $min, $max) as $subset) {
                $length = strlen($subset);
                $groups[$length][$subset] ??= (object) ['word' => $subset, 'count' => 0, 'score' => 0, 'scored' => 0];
                $groups[$length][$subset]->count += $alphagram->count;
                $groups[$length][$subset]->score += $alphagram->score;
                $groups[$length][$subset]->scored += $alphagram->scored;
            }
        }

        ksort($groups);

        return array_map(fn (array $group): array => array_slice($this->ranked($group), 0, $limit), $groups);
    }

    /**
     * The distinct sub-multisets of a word's letters with a length in the range (letters are
     * in alphabetical order, so equal subsets are equal strings).
     *
     * @return list<string>
     */
    public static function subsets(string $alphagram, int $min, int $max): array
    {
        $letters = str_split($alphagram);
        $count = count($letters);
        $found = [];

        for ($mask = 1; $mask < (1 << $count); $mask++) {
            $length = substr_count(decbin($mask), '1');

            if ($length < $min || $length > $max) {
                continue;
            }

            $subset = '';

            for ($i = 0; $i < $count; $i++) {
                if ($mask & (1 << $i)) {
                    $subset .= $letters[$i];
                }
            }

            $found[$subset] = true;
        }

        return array_keys($found);
    }

    /**
     * The endings of all bingos as rings for a sunburst chart: the last letter, the last two
     * and the last three. Small slices are folded into a "~" (some other letter) slice at each
     * level, and that slice carries on through the outer rings (`~D`, then `~~D`).
     *
     * @return array{tree: list<array<string, mixed>>, total: int}
     */
    public function tails(): array
    {
        $counts = [];
        $total = 0;

        foreach ($this->bingos as [$word]) {
            if (strlen($word) < 3) {
                continue;
            }

            $counts[$word[-1]][$word[-2]][$word[-3]] = ($counts[$word[-1]][$word[-2]][$word[-3]] ?? 0) + 1;
            $total++;
        }

        ksort($counts);

        $tree = [];
        $otherTotal = 0;
        $index = 0;

        foreach ($counts as $last => $second) {
            $index++;
            $firstSum = array_sum(array_map(array_sum(...), $second));

            if ($firstSum / $total < 0.05) {
                $otherTotal += $firstSum;

                continue;
            }

            ksort($second);
            $children = [];
            $otherSecond = 0;

            foreach ($second as $secondLetter => $third) {
                $secondSum = array_sum($third);

                if ($secondSum / $firstSum < 0.10) {
                    $otherSecond += $secondSum;

                    continue;
                }

                ksort($third);
                $leaves = [];
                $otherThird = 0;

                foreach ($third as $thirdLetter => $count) {
                    if ($count / $secondSum < 0.15) {
                        $otherThird += $count;
                    } else {
                        $leaves[] = $this->node(strtoupper($thirdLetter . $secondLetter . $last), $index, 3, value: $count);
                    }
                }

                if ($otherThird > 0) {
                    $leaves[] = $this->otherSlice('~' . strtoupper($secondLetter . $last), 3, $otherThird);
                }

                $children[] = $this->node(strtoupper($secondLetter . $last), $index, 2, children: $leaves);
            }

            if ($otherSecond > 0) {
                $children[] = $this->otherSlice('~' . strtoupper($last), 2, $otherSecond);
            }

            $tree[] = $this->node(strtoupper($last), $index, 1, children: $children);
        }

        if ($otherTotal > 0) {
            $tree[] = $this->otherSlice('~', 1, $otherTotal);
        }

        return ['tree' => $tree, 'total' => $total];
    }

    /**
     * A colour for a ring-1 letter (index 1 and up) lightened for outer rings; index 0 is grey.
     */
    public static function color(int $index, int $level): string
    {
        $base = $index === 0 ? [153, 153, 153] : self::COLORS[($index - 1) % count(self::COLORS)];
        $lighten = (($level - 1) * 10) / 100;

        return sprintf('#%02x%02x%02x', ...array_map(fn (int $channel): int => (int) ($channel * (1 - $lighten) + 255 * $lighten), $base));
    }

    /**
     * A folded-away slice: "some other letter" followed by the known ending. It continues as a
     * single slice through the remaining rings so the chart stays complete.
     *
     * @return array<string, mixed>
     */
    private function otherSlice(string $name, int $level, int $value): array
    {
        if ($level >= 3) {
            return $this->node($name, 0, $level, value: $value);
        }

        return $this->node($name, 0, $level, children: [$this->otherSlice('~' . $name, $level + 1, $value)]);
    }

    /**
     * @param  list<array<string, mixed>>|null  $children
     * @return array<string, mixed>
     */
    private function node(string $name, int $index, int $level, ?int $value = null, ?array $children = null): array
    {
        return array_filter([
            'name'      => $name,
            'value'     => $value,
            'itemStyle' => ['color' => self::color($index, $level)],
            'children'  => $children,
        ], fn (mixed $part): bool => $part !== null);
    }

    /**
     * Most played first, then highest average score, then alphabetical so the order is stable.
     *
     * @param  array<string, object{word: string, count: int, score: int, scored: int}>  $groups
     * @return list<object{word: string, count: int, score: int, scored: int, average_score: int}>
     */
    private function ranked(array $groups): array
    {
        $ranked = array_map(fn (object $group): object => (object) [
            'word'          => $group->word,
            'count'         => $group->count,
            'score'         => $group->score,
            'scored'        => $group->scored,
            'average_score' => $group->scored === 0 ? 0 : (int) round($group->score / $group->scored),
        ], array_values($groups));

        usort($ranked, fn (object $a, object $b): int => [$b->count, $b->average_score, $a->word] <=> [$a->count, $a->average_score, $b->word]);

        return $ranked;
    }
}
