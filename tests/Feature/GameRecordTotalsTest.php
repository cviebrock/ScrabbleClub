<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameRecordTotalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_record_totals_tally_wins_ties_losses_and_averages_per_group(): void
    {
        $ann = Player::factory()->create();
        $bob = Player::factory()->create();

        Game::factory()->matched()->create(['player_id' => $ann->id, 'opponent_id' => $bob->id, 'player_score' => 400, 'opponent_score' => 300]);
        Game::factory()->matched()->create(['player_id' => $ann->id, 'opponent_id' => $bob->id, 'player_score' => 350, 'opponent_score' => 350]);
        Game::factory()->matched()->create(['player_id' => $bob->id, 'opponent_id' => $ann->id, 'player_score' => 300, 'opponent_score' => 400]);

        $ann = Game::query()->where('player_id', $ann->id)->withRecordTotals()->toBase()->first();

        $this->assertEquals(
            ['games_played' => 3, 'wins' => 2, 'ties' => 1, 'losses' => 0, 'average_score' => 383, 'average_opponent_score' => 317, 'average_spread' => 67],
            (array) $ann,
        );
    }
}
