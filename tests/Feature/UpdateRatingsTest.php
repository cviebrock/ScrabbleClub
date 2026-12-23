<?php

namespace Tests\Feature;

use App\Actions\UpdateRatingsForDate;
use App\Models\Game;
use App\Models\Player;
use App\Models\Rating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UpdateRatingsTest extends TestCase
{
    use RefreshDatabase;

    private ?Game $sentinel = null;

    private function playedGame(string $date, Player $player, Player $opponent, int $playerScore, int $opponentScore): Game
    {
        return Game::factory()->matched()->create([
            'date'           => $date,
            'player_id'      => $player->id,
            'opponent_id'    => $opponent->id,
            'player_score'   => $playerScore,
            'opponent_score' => $opponentScore,
        ]);
    }

    /**
     * Games the player played long ago, which only matter for their K-factor. They are "complete"
     * because they point at a sentinel game, which is not itself complete.
     */
    private function giveGamesPlayed(Player $player, int $count): void
    {
        // High ids, so they cannot collide with the explicit player ids used by the historical nights.
        $sentinel = $this->sentinel ??= Game::factory()->create([
            'date'        => '1999-01-01',
            'player_id'   => Player::factory()->create(['id' => 900001]),
            'opponent_id' => Player::factory()->create(['id' => 900002]),
        ]);

        Game::query()->insert(array_fill(0, $count, [
            'date'         => '2000-01-01', 'player_id' => $player->id, 'opponent_id' => $sentinel->player_id,
            'player_score' => 0, 'opponent_score' => 0, 'spread' => 0, 'matching_game_id' => $sentinel->id,
            'created_at'   => now(), 'updated_at' => now(),
        ]));
    }

    private function ratingOn(string $date, Player $player): Rating
    {
        return Rating::query()->where('player_id', $player->id)->whereDate('date', $date)->firstOrFail();
    }

    public function test_a_night_is_rated_from_each_players_initial_rating(): void
    {
        $alice = Player::factory()->create(['initial_rating' => 1000]);
        $bob = Player::factory()->create(['initial_rating' => 1400]);
        $this->playedGame('2026-01-01', $alice, $bob, 400, 300);

        $nights = (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-01'));

        $this->assertSame(1, $nights);
        $this->assertSame(2, Rating::count());

        $aliceRating = $this->ratingOn('2026-01-01', $alice);
        $this->assertSame(1000, $aliceRating->starting_rating);
        $this->assertSame(1, $aliceRating->games_played);
        $this->assertSame(1400, $aliceRating->total_opponents_ratings);
        $this->assertSame(30, $aliceRating->k_factor);
        $this->assertSame('0.09', $aliceRating->expected_wins);
        $this->assertSame(1027, $aliceRating->ending_rating);
        $this->assertSame(1800, $aliceRating->performance_rating);

        $this->assertSame(1400 - 27, $this->ratingOn('2026-01-01', $bob)->ending_rating);
    }

    public function test_ties_count_half_a_win(): void
    {
        $alice = Player::factory()->create(['initial_rating' => 1200]);
        $bob = Player::factory()->create(['initial_rating' => 1200]);
        $this->playedGame('2026-01-01', $alice, $bob, 350, 350);

        (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-01'));

        $rating = $this->ratingOn('2026-01-01', $alice);
        $this->assertSame('0.50', $rating->games_won);
        $this->assertSame(1200, $rating->ending_rating);
        $this->assertSame(1200, $rating->performance_rating);
    }

    public function test_unmatched_games_are_not_rated(): void
    {
        $alice = Player::factory()->create();
        $bob = Player::factory()->create();
        Game::factory()->create(['date' => '2026-01-01', 'player_id' => $alice->id, 'opponent_id' => $bob->id]);

        $nights = (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-01'));

        $this->assertSame(0, $nights);
        $this->assertSame(0, Rating::count());
    }

    public function test_ratings_carry_over_and_a_change_recalculates_every_later_night(): void
    {
        $alice = Player::factory()->create(['initial_rating' => 1000]);
        $bob = Player::factory()->create(['initial_rating' => 1000]);
        $first = $this->playedGame('2026-01-01', $alice, $bob, 400, 300);
        $this->playedGame('2026-01-08', $alice, $bob, 400, 300);
        $this->playedGame('2026-01-15', $bob, $alice, 400, 300);

        $this->assertSame(3, (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-01')));

        $afterFirst = $this->ratingOn('2026-01-01', $alice)->ending_rating;
        $this->assertSame($afterFirst, $this->ratingOn('2026-01-08', $alice)->starting_rating);
        $this->assertSame(
            $this->ratingOn('2026-01-08', $alice)->ending_rating,
            $this->ratingOn('2026-01-15', $alice)->starting_rating,
        );

        // Bob actually won the first night: every later night changes too.
        $first->deleteWithMatch();
        $this->playedGame('2026-01-01', $bob, $alice, 400, 300);

        $this->assertSame(3, (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-01')));

        $this->assertSame(3, Rating::query()->whereDate('date', '>=', '2026-01-01')->distinct()->count('date'));
        $this->assertSame(1015, $this->ratingOn('2026-01-01', $bob)->ending_rating);
        $this->assertSame(985, $this->ratingOn('2026-01-08', $alice)->starting_rating);
        $this->assertGreaterThan(
            $this->ratingOn('2026-01-01', $alice)->ending_rating,
            $this->ratingOn('2026-01-08', $alice)->ending_rating,
        );
    }

    public function test_only_nights_from_the_date_on_are_replaced(): void
    {
        $alice = Player::factory()->create(['initial_rating' => 1000]);
        $bob = Player::factory()->create(['initial_rating' => 1000]);
        $this->playedGame('2026-01-01', $alice, $bob, 400, 300);
        $this->playedGame('2026-01-08', $alice, $bob, 400, 300);

        (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-01'));
        $untouched = $this->ratingOn('2026-01-01', $alice)->only(['id', 'ending_rating']);

        (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-08'));

        $this->assertSame($untouched, $this->ratingOn('2026-01-01', $alice)->only(['id', 'ending_rating']));
        $this->assertSame(4, Rating::count());
    }

    public function test_the_k_factor_drops_after_fifty_complete_games(): void
    {
        $veteran = Player::factory()->create(['initial_rating' => 1000]);
        $newcomer = Player::factory()->create(['initial_rating' => 1000]);
        $this->giveGamesPlayed($veteran, 50);
        $this->giveGamesPlayed($newcomer, 49);

        $this->playedGame('2026-01-01', $veteran, $newcomer, 400, 300);

        (new UpdateRatingsForDate)->handle(Carbon::parse('2026-01-01'));

        $this->assertSame(20, $this->ratingOn('2026-01-01', $veteran)->k_factor);
        $this->assertSame(30, $this->ratingOn('2026-01-01', $newcomer)->k_factor);
        $this->assertSame(20, $veteran->kFactorOn(Carbon::parse('2026-01-01')));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function historicalNights(): array
    {
        $nights = json_decode((string) file_get_contents(__DIR__ . '/../Fixtures/historical_ratings.json'), true, flags: JSON_THROW_ON_ERROR);

        $cases = [];

        foreach ($nights as $night) {
            $cases[$night['date']] = [$night];
        }

        return $cases;
    }

    /**
     * Each night in the fixture is a real night from the club's history, with the ratings the old
     * site worked out for it. Recalculating the night must reproduce them exactly.
     *
     * @param  array{date: string, players: array<int, array{initial_rating: int, games_before: int}>, games: list<array{int, int, int, int}>, expected: list<array<string, float|int>>}  $night
     */
    #[DataProvider('historicalNights')]
    public function test_it_reproduces_the_ratings_of_real_nights(array $night): void
    {
        $date = Carbon::parse($night['date']);

        foreach ($night['players'] as $id => $player) {
            Player::factory()->create(['id' => $id, 'initial_rating' => $player['initial_rating']]);
        }

        foreach ($night['players'] as $id => $player) {
            $this->giveGamesPlayed(Player::query()->findOrFail($id), $player['games_before']);
        }

        foreach ($night['games'] as [$playerId, $opponentId, $playerScore, $opponentScore]) {
            Game::create([
                'date'         => $date, 'player_id' => $playerId, 'opponent_id' => $opponentId,
                'player_score' => $playerScore, 'opponent_score' => $opponentScore,
            ]);
        }

        // The fixture only holds complete games, so mark them all as complete.
        Game::query()->whereDate('date', $date)->update(['matching_game_id' => Game::query()->whereDate('date', $date)->min('id')]);

        (new UpdateRatingsForDate)->handle($date);

        $this->assertSame(count($night['expected']), Rating::query()->whereDate('date', $date)->count());

        foreach ($night['expected'] as $expected) {
            $actual = $this->ratingOn($night['date'], Player::query()->findOrFail($expected['player_id']));

            $this->assertEquals($expected['games_played'], $actual->games_played, "games played, player {$expected['player_id']}");
            $this->assertEquals($expected['games_won'], $actual->games_won, "games won, player {$expected['player_id']}");
            $this->assertSame($expected['total_opponents_ratings'], $actual->total_opponents_ratings, "opponents, player {$expected['player_id']}");
            $this->assertSame($expected['k_factor'], $actual->k_factor, "K, player {$expected['player_id']}");
            $this->assertEquals($expected['expected_wins'], $actual->expected_wins, "expected wins, player {$expected['player_id']}");
            $this->assertSame($expected['performance_rating'], $actual->performance_rating, "performance, player {$expected['player_id']}");
            $this->assertSame($expected['ending_rating'], $actual->ending_rating, "ending rating, player {$expected['player_id']}");
        }
    }
}
