<?php

namespace Tests\Unit;

use App\Support\BingoAnalysis;
use PHPUnit\Framework\TestCase;

class BingoAnalysisTest extends TestCase
{
    public function test_letter_frequency_is_a_percentage_of_all_letters(): void
    {
        $frequency = (new BingoAnalysis([['aaab', 60], ['AB', null]]))->letterFrequency();

        $this->assertSame(26, count($frequency));
        $this->assertSame(66.67, $frequency['a']);
        $this->assertSame(33.33, $frequency['b']);
        $this->assertSame(0.0, $frequency['z']);
    }

    public function test_alphagrams_are_ranked_by_times_played_then_average_score(): void
    {
        $analysis = new BingoAnalysis([
            ['stoned', 70], ['tonsed', 80], ['detons', null], // one alphagram, three plays
            ['tones', 90], ['onset', 100],                    // another, two plays
            ['aeinrst', 50],                                  // a third, one play
        ]);

        $alphagrams = $analysis->alphagrams(2);

        $this->assertSame(['denost', 'enost'], array_column($alphagrams, 'word'));
        $this->assertSame([3, 2], array_column($alphagrams, 'count'));
        $this->assertSame([75, 95], array_column($alphagrams, 'average_score'));
    }

    public function test_subsets_are_distinct_and_within_the_length_range(): void
    {
        $subsets = BingoAnalysis::subsets('aabc', 2, 3);

        $this->assertEqualsCanonicalizing(['aa', 'ab', 'ac', 'bc', 'aab', 'aac', 'abc'], $subsets);
    }

    public function test_stems_count_each_distinct_subset_once_per_alphagram(): void
    {
        $stems = (new BingoAnalysis([['aabbcc', 100], ['aabbcc', 80]]))->stems(min: 4, max: 4, alphagrams: 5);

        $aabb = collect($stems[4])->firstWhere('word', 'aabb');

        $this->assertSame(2, $aabb->count);
        $this->assertSame(90, $aabb->average_score);
    }

    public function test_tails_fold_small_slices_into_an_other_slice(): void
    {
        $words = [];
        foreach (range(1, 20) as $i) {
            $words[] = ['stones', 70];   // ...nes
        }
        foreach (range(1, 20) as $i) {
            $words[] = ['stoners', 70];  // ...ers
        }
        $words[] = ['rarely', 60];       // 1 of 41: under 5%, so folded away

        $tails = (new BingoAnalysis($words))->tails();

        $this->assertSame(41, $tails['total']);
        $names = array_column($tails['tree'], 'name');
        $this->assertSame(['S', '~'], $names);
        $this->assertSame(40, collect($tails['tree'][0]['children'])->sum(fn ($child) => $child['value'] ?? collect($child['children'])->sum('value')));
        $this->assertSame(1, $tails['tree'][1]['value']);
    }

    public function test_colours_are_lightened_for_outer_rings_and_grey_for_other(): void
    {
        $this->assertSame('#999999', BingoAnalysis::color(0, 1));
        $this->assertSame('#4572a7', BingoAnalysis::color(1, 1));
        $this->assertNotSame(BingoAnalysis::color(1, 1), BingoAnalysis::color(1, 3));
    }
}
