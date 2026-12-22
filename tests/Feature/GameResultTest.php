<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\GameResult;
use App\Models\Player;
use App\Queries\GameNightSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameResultTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_complete_game_appears_once_from_the_winners_point_of_view(): void
    {
        $ann = Player::factory()->create();
        $bob = Player::factory()->create();

        $game = Game::factory()->matched()->create(['date' => '2024-05-02', 'player_id' => $bob->id, 'opponent_id' => $ann->id, 'player_score' => 300, 'opponent_score' => 400]);

        $this->assertSame(1, GameResult::query()->count());

        $result = GameResult::query()->firstOrFail();

        $this->assertSame($ann->id, $result->winner_id);
        $this->assertSame($bob->id, $result->loser_id);
        $this->assertSame(400, $result->winner_score);
        $this->assertSame(300, $result->loser_score);
        $this->assertSame(100, $result->spread);
        $this->assertSame('2024-05-02', $result->date->toDateString());
        $this->assertTrue($result->winner->is($ann));
        $this->assertTrue($result->loser->is($bob));
        $this->assertSame($game->matching_game_id, $result->id);
    }

    public function test_a_tie_appears_once_as_the_row_of_the_higher_player_id(): void
    {
        $ann = Player::factory()->create();
        $bob = Player::factory()->create();

        Game::factory()->matched()->create(['player_id' => $ann->id, 'opponent_id' => $bob->id, 'player_score' => 350, 'opponent_score' => 350]);

        $result = GameResult::query()->sole();

        $this->assertSame(0, $result->spread);
        $this->assertSame($bob->id, $result->winner_id);
    }

    public function test_unmatched_games_are_left_out(): void
    {
        Game::factory()->create(['player_score' => 400, 'opponent_score' => 300]);

        $this->assertSame(0, GameResult::query()->count());
    }

    public function test_the_model_is_read_only(): void
    {
        Game::factory()->matched()->create(['player_score' => 400, 'opponent_score' => 300]);

        $this->assertFalse(GameResult::query()->firstOrFail()->delete());
        $this->assertSame(1, GameResult::query()->count());
    }

    public function test_a_night_summary_counts_complete_games_once(): void
    {
        Game::factory()->matched()->count(3)->create(['date' => '2024-05-02', 'player_score' => 400, 'opponent_score' => 300]);
        Game::factory()->matched()->create(['date' => '2024-05-09']);

        $summary = new GameNightSummary('2024-05-02');

        $this->assertSame(3, $summary->overall()['total_games']);
        $this->assertSame(350.0, $summary->overall()['average_score']);
        $this->assertCount(3, $summary->games());
    }
}
