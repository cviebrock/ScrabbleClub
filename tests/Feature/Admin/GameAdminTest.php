<?php

namespace Tests\Feature\Admin;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use App\Models\Rating;
use App\Models\User;
use App\Models\Word;
use App\Models\WordList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GameAdminTest extends TestCase
{
    use RefreshDatabase;

    private Player $alice;

    private Player $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        $this->alice = Player::factory()->create(['firstname' => 'Alice', 'lastname' => 'Adams', 'initial_rating' => 1000]);
        $this->bob = Player::factory()->create(['firstname' => 'Bob', 'lastname' => 'Brown', 'initial_rating' => 1000]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function entry(array $overrides = []): array
    {
        return [
            'date'      => '2026-03-05',
            'player_id' => $this->alice->id,
            'games'     => [
                ['opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300],
                ['opponent_id' => '', 'player_score' => '', 'opponent_score' => ''],
            ],
            'bingos' => '',
            ...$overrides,
        ];
    }

    private function wordList(): void
    {
        $list = WordList::factory()->effective('2020-01-01')->create(['id' => 'wow24']);
        Word::factory()->for($list, 'wordList')->spelling('stoned')->create();
    }

    public function test_player_fields_use_the_type_ahead_picker_with_every_player_available(): void
    {
        $this->get(route('admin.games.create'))
            ->assertOk()
            ->assertSee('playerPicker', false)
            ->assertSee('name="games[7][opponent_id]"', false)
            ->assertSee('Alice Adams')
            ->assertDontSee('<datalist', false);
    }

    public function test_games_are_saved_with_their_spread_and_blank_rows_are_skipped(): void
    {
        $this->post(route('admin.games.store'), $this->entry())
            ->assertRedirect(route('admin.games.create'))
            ->assertSessionHas('success');

        $this->assertSame(1, Game::count());
        $game = Game::firstOrFail();
        $this->assertSame($this->alice->id, $game->player_id);
        $this->assertSame($this->bob->id, $game->opponent_id);
        $this->assertSame(100, $game->spread);
        $this->assertNull($game->matching_game_id);
    }

    public function test_the_other_players_entry_is_matched_automatically(): void
    {
        $this->post(route('admin.games.store'), $this->entry());
        $this->post(route('admin.games.store'), $this->entry([
            'player_id' => $this->bob->id,
            'games'     => [['opponent_id' => $this->alice->id, 'player_score' => 300, 'opponent_score' => 400]],
        ]))->assertSessionHas('success');

        [$first, $second] = Game::orderBy('id')->get();
        $this->assertSame($second->id, $first->matching_game_id);
        $this->assertSame($first->id, $second->matching_game_id);
        $this->assertSame(-100, $second->spread);
    }

    public function test_different_scores_are_not_matched(): void
    {
        $this->post(route('admin.games.store'), $this->entry());
        $this->post(route('admin.games.store'), $this->entry([
            'player_id' => $this->bob->id,
            'games'     => [['opponent_id' => $this->alice->id, 'player_score' => 301, 'opponent_score' => 400]],
        ]));

        $this->assertSame(2, Game::whereNull('matching_game_id')->count());
    }

    public function test_repeat_games_between_the_same_players_each_match_one_game(): void
    {
        $this->post(route('admin.games.store'), $this->entry([
            'games' => [
                ['opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300],
                ['opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300],
            ],
        ]));
        $this->post(route('admin.games.store'), $this->entry([
            'player_id' => $this->bob->id,
            'games'     => [['opponent_id' => $this->alice->id, 'player_score' => 300, 'opponent_score' => 400]],
        ]));

        $this->assertSame(2, Game::whereNotNull('matching_game_id')->count());
        $this->assertSame(1, Game::whereNull('matching_game_id')->count());
    }

    public function test_the_date_is_remembered_for_the_next_entry(): void
    {
        $this->post(route('admin.games.store'), $this->entry(['date' => '2026-02-19']));

        $this->get(route('admin.games.create'))->assertOk()->assertSee('value="2026-02-19"', false);
    }

    public function test_the_date_defaults_to_the_most_recent_thursday(): void
    {
        Carbon::setTestNow('2026-03-08 12:00:00');
        $this->get(route('admin.games.create'))->assertSee('value="2026-03-05"', false);

        Carbon::setTestNow('2026-03-12 12:00:00');
        $this->get(route('admin.games.create'))->assertSee('value="2026-03-12"', false);

        Carbon::setTestNow();
    }

    public function test_the_entry_is_validated(): void
    {
        $this->post(route('admin.games.store'), $this->entry(['games' => []]))->assertSessionHasErrors('games');

        $this->post(route('admin.games.store'), $this->entry([
            'date'      => '5 March',
            'player_id' => 999999,
            'games'     => [
                ['opponent_id' => $this->alice->id, 'player_score' => 400, 'opponent_score' => 300],
                ['opponent_id' => $this->bob->id, 'player_score' => '', 'opponent_score' => 'x'],
            ],
        ]))->assertSessionHasErrors([
            'date', 'player_id', 'games.1.player_score', 'games.1.opponent_score',
        ]);

        $this->post(route('admin.games.store'), $this->entry([
            'games' => [['opponent_id' => $this->alice->id, 'player_score' => 400, 'opponent_score' => 300]],
        ]))->assertSessionHasErrors('games.0.opponent_id');

        $this->assertSame(0, Game::count());
    }

    public function test_errors_point_at_the_row_they_belong_to_even_when_earlier_rows_are_blank(): void
    {
        $this->post(route('admin.games.store'), $this->entry([
            'games' => [
                ['opponent_id' => '', 'player_score' => '', 'opponent_score' => ''],
                ['opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => ''],
            ],
        ]))->assertSessionHasErrors(['games.1.opponent_score']);
    }

    public function test_bingos_are_saved_and_checked_against_the_word_list_for_the_night(): void
    {
        $this->wordList();

        $this->post(route('admin.games.store'), $this->entry(['bingos' => "stoned 72\nzzzzzzz 80, qqqqqq"]))
            ->assertSessionHas('success');

        $this->assertSame(3, Bingo::count());

        $stoned = Bingo::where('word', 'stoned')->firstOrFail();
        $this->assertTrue($stoned->is_valid);
        $this->assertSame(72, $stoned->score);
        $this->assertSame($this->alice->id, $stoned->player_id);
        $this->assertSame('2026-03-05', $stoned->date->toDateString());

        $this->assertFalse(Bingo::where('word', 'zzzzzzz')->firstOrFail()->is_valid);
        $this->assertSame(80, Bingo::where('word', 'zzzzzzz')->firstOrFail()->score);
        $this->assertNull(Bingo::where('word', 'qqqqqq')->firstOrFail()->score);
    }

    public function test_a_list_of_words_with_and_without_scores_is_accepted(): void
    {
        $this->wordList();

        $this->post(route('admin.games.store'), $this->entry(['bingos' => 'stoned 72, shelter, jumping 110']))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, Bingo::count());
        $this->assertSame(110, Bingo::where('word', 'jumping')->firstOrFail()->score);
    }

    public function test_a_dash_does_not_separate_a_word_from_its_score(): void
    {
        $this->wordList();

        $this->post(route('admin.games.store'), $this->entry(['bingos' => 'shelter-68']))
            ->assertSessionHasErrors('bingos');

        $this->assertSame(0, Game::count());
    }

    public function test_a_game_score_can_be_at_most_the_maximum_game_score(): void
    {
        $over = ['opponent_id' => $this->bob->id, 'player_score' => Game::MAXIMUM_SCORE + 1, 'opponent_score' => 300];

        $this->post(route('admin.games.store'), $this->entry(['games' => [$over]]))->assertSessionHasErrors('games.0.player_score');
        $this->assertSame(0, Game::count());

        $top = ['opponent_id' => $this->bob->id, 'player_score' => Game::MAXIMUM_SCORE, 'opponent_score' => 300];

        $this->post(route('admin.games.store'), $this->entry(['games' => [$top]]))->assertSessionHasNoErrors();
        $this->assertSame(Game::MAXIMUM_SCORE, Game::query()->where('player_id', $this->alice->id)->firstOrFail()->player_score);
    }

    public function test_the_game_forms_offer_the_maximum_game_score(): void
    {
        $this->get(route('admin.games.create'))->assertSee('max="' . Game::MAXIMUM_SCORE . '"', false);
    }

    public function test_a_bingo_cannot_score_less_than_the_minimum_or_more_than_the_maximum(): void
    {
        $this->wordList();

        foreach (['stoned 52', 'stoned 0', 'stoned ' . (Bingo::MAXIMUM_SCORE + 1)] as $bingos) {
            $this->post(route('admin.games.store'), $this->entry(['bingos' => $bingos]))->assertSessionHasErrors('bingos');
        }

        $this->post(route('admin.games.store'), $this->entry(['bingos' => 'stoned 55']))->assertSessionHasNoErrors();
        $this->assertSame(55, Bingo::firstOrFail()->score);
    }

    public function test_the_bingo_box_suggests_random_words_from_the_current_word_list(): void
    {
        $list = WordList::factory()->effective('2020-01-01')->create(['id' => 'wow24']);
        foreach (['stoners', 'shelters', 'jumpings', 'planters'] as $word) {
            Word::factory()->for($list, 'wordList')->spelling($word)->create();
        }
        Word::factory()->for($list, 'wordList')->spelling('cat')->create();

        $placeholder = $this->get(route('admin.games.create'))->assertOk()->viewData('bingoPlaceholder');

        $entries = explode(', ', $placeholder);
        $this->assertCount(3, $entries);

        foreach ($entries as $entry) {
            [$word, $score] = explode(' ', $entry);
            $this->assertContains($word, ['stoners', 'shelters', 'jumpings', 'planters']);
            $this->assertGreaterThanOrEqual(60, (int) $score);
            $this->assertLessThanOrEqual(100, (int) $score);
        }
    }

    public function test_the_bingo_box_has_a_fixed_example_when_there_is_no_word_list(): void
    {
        $this->get(route('admin.games.create'))->assertOk()->assertSee('placeholder="stoned 72, shelter, jumping 110"', false);
    }

    public function test_an_unreadable_bingo_list_saves_nothing(): void
    {
        $this->wordList();

        $this->post(route('admin.games.store'), $this->entry(['bingos' => 'stoned 72 extra']))
            ->assertSessionHasErrors('bingos');

        $this->assertSame(0, Game::count());
        $this->assertSame(0, Bingo::count());
    }

    public function test_bingos_cannot_be_entered_when_there_is_no_word_list(): void
    {
        $this->post(route('admin.games.store'), $this->entry(['bingos' => 'stoned']))
            ->assertSessionHasErrors('bingos');

        $this->assertSame(0, Game::count());
    }

    public function test_the_games_list_shows_each_night_and_whether_its_ratings_are_up_to_date(): void
    {
        Game::factory()->matched()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id]);
        Game::factory()->create(['date' => '2026-03-12', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id]);

        $this->get(route('admin.games.index'))
            ->assertOk()
            ->assertSee('05-Mar-2026')
            ->assertSee('12-Mar-2026')
            ->assertSee('Needs updating')
            ->assertSee('No complete games')
            ->assertSee(route('admin.games.ratings.update', '2026-03-05'), false);

        $this->post(route('admin.games.ratings.update', '2026-03-05'))->assertRedirect();

        $this->get(route('admin.games.index'))->assertSee('Up to date')->assertDontSee('Needs updating');
    }

    public function test_a_night_lists_matched_games_once_and_unmatched_games_separately(): void
    {
        $carol = Player::factory()->create(['firstname' => 'Carol', 'lastname' => 'Clark']);
        Game::factory()->matched()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300]);
        Game::factory()->matched()->create(['date' => '2026-03-05', 'player_id' => $this->bob->id, 'opponent_id' => $carol->id, 'player_score' => 350, 'opponent_score' => 350]);
        Game::factory()->create(['date' => '2026-03-05', 'player_id' => $carol->id, 'opponent_id' => $this->alice->id, 'player_score' => 280, 'opponent_score' => 390]);
        Bingo::factory()->phoney()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'word' => 'zzzzzzz']);

        $response = $this->get(route('admin.games.night', '2026-03-05'))->assertOk();

        $this->assertCount(2, $response->viewData('matched'));
        $this->assertCount(1, $response->viewData('unmatched'));
        $response->assertSee('Unmatched Games')->assertSee('Matched Games')->assertSee('ZZZZZZZ')->assertSee('(phoney)');
    }

    public function test_a_tied_game_is_listed_as_the_row_of_the_higher_player_id_like_the_public_summary(): void
    {
        Game::factory()->matched()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 350, 'opponent_score' => 350]);

        $matched = $this->get(route('admin.games.night', '2026-03-05'))->assertOk()->viewData('matched');

        $this->assertCount(1, $matched);
        $this->assertSame(max($this->alice->id, $this->bob->id), $matched->first()->player_id);
    }

    public function test_a_date_that_does_not_exist_is_not_found_rather_than_rolled_into_the_next_month(): void
    {
        Game::factory()->matched()->create(['date' => '2026-03-02']);

        $this->get(route('admin.games.night', '2026-02-31'))->assertNotFound();
        $this->get(route('admin.games.ratings', '2026-02-31'))->assertNotFound();
        $this->get(route('admin.games.night', '2026-03-02'))->assertOk();
    }

    public function test_a_night_with_no_games_is_not_found(): void
    {
        $this->get(route('admin.games.night', '2026-03-05'))->assertNotFound();
    }

    public function test_a_game_can_be_matched_by_creating_the_other_players_entry(): void
    {
        $game = Game::factory()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300]);

        $this->post(route('admin.games.match', $game))->assertRedirect(route('admin.games.night', '2026-03-05'));

        $game->refresh();
        $mirror = Game::findOrFail($game->matching_game_id);
        $this->assertSame($this->bob->id, $mirror->player_id);
        $this->assertSame(300, $mirror->player_score);
        $this->assertSame(-100, $mirror->spread);
        $this->assertSame($game->id, $mirror->matching_game_id);
    }

    public function test_a_matched_game_cannot_be_matched_again(): void
    {
        $game = Game::factory()->matched()->create();

        $this->post(route('admin.games.match', $game))->assertStatus(422);
        $this->assertSame(2, Game::count());
    }

    public function test_editing_a_matched_game_changes_both_rows_and_keeps_them_matched(): void
    {
        $game = Game::factory()->matched()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300]);

        $this->put(route('admin.games.update', $game), [
            'date'         => '2026-03-12', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id,
            'player_score' => 410, 'opponent_score' => 305,
        ])->assertRedirect(route('admin.games.night', '2026-03-12'));

        $game->refresh();
        $mirror = Game::findOrFail($game->matching_game_id);
        $this->assertSame(105, $game->spread);
        $this->assertSame('2026-03-12', $mirror->date->toDateString());
        $this->assertSame(305, $mirror->player_score);
        $this->assertSame(410, $mirror->opponent_score);
        $this->assertSame($game->id, $mirror->matching_game_id);
    }

    public function test_editing_an_unmatched_game_matches_it_when_it_now_fits_a_waiting_game(): void
    {
        $waiting = Game::factory()->create(['date' => '2026-03-05', 'player_id' => $this->bob->id, 'opponent_id' => $this->alice->id, 'player_score' => 300, 'opponent_score' => 400]);
        $game = Game::factory()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 401, 'opponent_score' => 300]);

        $this->put(route('admin.games.update', $game), [
            'date'         => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id,
            'player_score' => 400, 'opponent_score' => 300,
        ])->assertRedirect();

        $this->assertSame($waiting->id, $game->refresh()->matching_game_id);
        $this->assertSame($game->id, $waiting->refresh()->matching_game_id);
    }

    public function test_a_game_cannot_be_edited_to_have_a_player_play_themselves(): void
    {
        $game = Game::factory()->create();

        $this->put(route('admin.games.update', $game), [
            'date'         => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->alice->id,
            'player_score' => 400, 'opponent_score' => 300,
        ])->assertSessionHasErrors('opponent_id');
    }

    public function test_deleting_a_matched_game_removes_both_rows(): void
    {
        $game = Game::factory()->matched()->create();
        $other = Game::factory()->matched()->create();

        $this->delete(route('admin.games.destroy', $game))->assertRedirect();

        $this->assertSame(2, Game::count());
        $this->assertModelMissing($game);
        $this->assertModelExists($other);
    }

    public function test_deleting_an_unmatched_game_removes_just_that_row(): void
    {
        $game = Game::factory()->create(['date' => '2026-03-05']);
        $other = Game::factory()->create(['date' => '2026-03-05']);

        $this->delete(route('admin.games.destroy', $game))->assertRedirect(route('admin.games.night', '2026-03-05'));

        $this->assertModelMissing($game);
        $this->assertModelExists($other);
    }

    public function test_deleting_the_last_game_of_a_night_returns_to_the_list(): void
    {
        $game = Game::factory()->create(['date' => '2026-03-05']);

        $this->delete(route('admin.games.destroy', $game))->assertRedirect(route('admin.games.index'));
    }

    public function test_ratings_are_recalculated_and_shown(): void
    {
        Game::factory()->matched()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300]);

        $this->get(route('admin.games.ratings', '2026-03-05'))->assertOk()->assertSee('There are no ratings for this night yet');

        $this->post(route('admin.games.ratings.update', '2026-03-05'))
            ->assertRedirect(route('admin.games.ratings', '2026-03-05'))
            ->assertSessionHas('success');

        $this->assertSame(2, Rating::count());

        $this->get(route('admin.games.ratings', '2026-03-05'))
            ->assertOk()
            ->assertSee('Alice Adams')
            ->assertSee('+15')
            ->assertSee('-15')
            ->assertSee('1015');
    }

    public function test_recalculating_rebuilds_later_nights_too(): void
    {
        Game::factory()->matched()->create(['date' => '2026-03-05', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300]);
        Game::factory()->matched()->create(['date' => '2026-03-12', 'player_id' => $this->alice->id, 'opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 300]);

        $this->post(route('admin.games.ratings.update', '2026-03-05'));

        $this->assertSame(4, Rating::count());
    }
}
