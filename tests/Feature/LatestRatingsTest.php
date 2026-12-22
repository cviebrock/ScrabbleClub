<?php

namespace Tests\Feature;

use App\Models\Player;
use App\Models\Rating;
use App\Queries\LatestRatings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LatestRatingsTest extends TestCase
{
    use RefreshDatabase;

    private Player $ann;

    private Player $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ann = Player::factory()->create(['initial_rating' => 1000]);
        $this->bob = Player::factory()->create(['initial_rating' => 1000]);
    }

    public function test_the_latest_rated_night_wins(): void
    {
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-01-10', 'ending_rating' => 1010]);
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-03-10', 'ending_rating' => 1030]);
        Rating::factory()->create(['player_id' => $this->bob->id, 'date' => '2024-02-10', 'ending_rating' => 990]);

        $this->assertSame([$this->ann->id => 1030, $this->bob->id => 990], LatestRatings::before()->all());
    }

    public function test_before_excludes_the_date_and_on_or_before_includes_it(): void
    {
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-01-10', 'ending_rating' => 1010]);
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-03-10', 'ending_rating' => 1030]);

        $this->assertSame(1010, LatestRatings::before('2024-03-10')->get($this->ann->id));
        $this->assertSame(1030, LatestRatings::onOrBefore('2024-03-10')->get($this->ann->id));
        $this->assertNull(LatestRatings::before('2024-01-10')->get($this->ann->id));
    }

    public function test_a_tie_on_the_date_goes_to_the_row_inserted_last(): void
    {
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-01-10', 'ending_rating' => 1010]);
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-01-10', 'ending_rating' => 1020]);

        $this->assertSame(1020, LatestRatings::before()->get($this->ann->id));
    }

    public function test_rows_without_an_ending_rating_or_a_date_are_not_rated_nights(): void
    {
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-01-10', 'ending_rating' => 1010]);
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-02-10', 'ending_rating' => null]);
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => null, 'ending_rating' => 1500]);

        $this->assertSame(1010, LatestRatings::before()->get($this->ann->id));
    }

    public function test_it_can_be_limited_to_one_player_and_leaves_out_unrated_players(): void
    {
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-01-10', 'ending_rating' => 1010]);

        $this->assertSame([$this->ann->id => 1010], LatestRatings::before(null, $this->ann->id)->all());
        $this->assertSame([], LatestRatings::before(null, $this->bob->id)->all());
    }

    public function test_the_player_model_falls_back_to_the_initial_rating(): void
    {
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-01-10', 'ending_rating' => 1010]);

        $this->assertSame(1010, $this->ann->currentRating());
        $this->assertSame(1000, $this->ann->ratingBefore(now()->setDate(2024, 1, 10)));
        $this->assertSame(1000, $this->bob->currentRating());
    }
}
