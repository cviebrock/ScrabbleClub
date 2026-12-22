<?php

namespace Tests\Feature;

use App\Models\Rating;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RatingDeltaLabelTest extends TestCase
{
    /**
     * @return array<string, array{int, int, string}>
     */
    public static function changes(): array
    {
        return [
            'a gain'    => [1000, 1015, '+15'],
            'a loss'    => [1000, 992, '-8'],
            'no change' => [1000, 1000, '+0'],
        ];
    }

    #[DataProvider('changes')]
    public function test_the_label_shows_the_rating_change_with_its_sign(int $starting, int $ending, string $label): void
    {
        $rating = new Rating(['starting_rating' => $starting, 'ending_rating' => $ending]);

        $this->assertSame($label, $rating->delta_label);
    }
}
