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

    public function test_tails_fold_small_slices_into_other_slices_that_continue_outwards(): void
    {
        $words = [...array_fill(0, 20, ['stoned', 70]), ...array_fill(0, 2, ['bared', 60]), ['sound', 50], ['rarely', 40]];

        $tails = (new BingoAnalysis($words))->tails();

        $this->assertSame(24, $tails['total']);

        // Ring 1: D is big enough; Y (1 of 24) is folded into ~, which continues as ~~ and ~~~.
        $this->assertSame(['D', '~'], array_column($tails['tree'], 'name'));
        $other = $tails['tree'][1];
        $this->assertSame('~~', $other['children'][0]['name']);
        $this->assertSame('~~~', $other['children'][0]['children'][0]['name']);
        $this->assertSame(1, $other['children'][0]['children'][0]['value']);

        // Ring 2 under D: ED is real, the single ND is folded into ~D, which continues as ~~D.
        $d = $tails['tree'][0];
        $this->assertSame(['ED', '~D'], array_column($d['children'], 'name'));
        $this->assertSame(['~~D'], array_column($d['children'][1]['children'], 'name'));
        $this->assertSame(1, $d['children'][1]['children'][0]['value']);

        // Ring 3 under ED: NED is real, RED (2 of 22) is folded into ~ED.
        $ed = $d['children'][0];
        $this->assertSame(['NED', '~ED'], array_column($ed['children'], 'name'));
        $this->assertSame([20, 2], array_column($ed['children'], 'value'));
    }

    public function test_colours_are_lightened_for_outer_rings_and_grey_for_other(): void
    {
        $this->assertSame('#999999', BingoAnalysis::color(0, 1));
        $this->assertSame('#4572a7', BingoAnalysis::color(1, 1));
        $this->assertNotSame(BingoAnalysis::color(1, 1), BingoAnalysis::color(1, 3));
    }
}
