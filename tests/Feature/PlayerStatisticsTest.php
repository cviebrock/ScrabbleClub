<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Player;
use App\Queries\PlayerStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerStatisticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_player_is_listed_with_their_full_name_record_and_best_score(): void
    {
        $ann = Player::factory()->create(['firstname' => 'Ann', 'lastname' => 'Anderson']);
        $cher = Player::factory()->create(['firstname' => '', 'lastname' => 'Cher']);

        Game::factory()->matched()->create(['date' => '2024-05-02', 'player_id' => $ann->id, 'opponent_id' => $cher->id, 'player_score' => 400, 'opponent_score' => 300]);
        Game::factory()->matched()->create(['date' => '2024-05-09', 'player_id' => $cher->id, 'opponent_id' => $ann->id, 'player_score' => 350, 'opponent_score' => 350]);

        $rows = (new PlayerStatistics)->forYear(2024)->keyBy('id');

        $this->assertSame('Ann Anderson', $rows[$ann->id]->full_name);
        $this->assertSame('Cher', $rows[$cher->id]->full_name);
        $this->assertSame([2, 1, 1, 0, 400], [$rows[$ann->id]->games_played, $rows[$ann->id]->wins, $rows[$ann->id]->ties, $rows[$ann->id]->losses, $rows[$ann->id]->best_score]);
        $this->assertSame([2, 0, 1, 1, 350], [$rows[$cher->id]->games_played, $rows[$cher->id]->wins, $rows[$cher->id]->ties, $rows[$cher->id]->losses, $rows[$cher->id]->best_score]);
    }

    public function test_players_with_no_games_in_the_year_are_left_out_and_the_busiest_come_first(): void
    {
        $ann = Player::factory()->create(['lastname' => 'Anderson']);
        $bob = Player::factory()->create(['lastname' => 'Brown']);
        $idle = Player::factory()->create();

        Game::factory()->matched()->create(['date' => '2024-05-02', 'player_id' => $ann->id, 'opponent_id' => $bob->id]);
        Game::factory()->matched()->create(['date' => '2024-05-09', 'player_id' => $bob->id, 'opponent_id' => $ann->id]);
        Game::factory()->matched()->create(['date' => '2023-05-09', 'player_id' => $idle->id, 'opponent_id' => $ann->id]);

        $ids = (new PlayerStatistics)->forYear(2024)->pluck('id')->all();

        $this->assertSame([$ann->id, $bob->id], $ids);
    }
}
