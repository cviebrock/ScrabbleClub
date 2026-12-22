<?php

namespace Tests\Feature;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Page;
use App\Models\Player;
use App\Models\Rating;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatisticsPagesTest extends TestCase
{
    use RefreshDatabase;

    private Player $ann;

    private Player $bob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ann = Player::factory()->create(['firstname' => 'Ann', 'lastname' => 'Anderson']);
        $this->bob = Player::factory()->create(['firstname' => 'Bob', 'lastname' => 'Brown']);

        Game::factory()->matched()->create(['date' => '2024-05-02', 'player_id' => $this->ann->id, 'opponent_id' => $this->bob->id, 'player_score' => 400, 'opponent_score' => 350]);
        Game::factory()->matched()->create(['date' => '2024-05-09', 'player_id' => $this->bob->id, 'opponent_id' => $this->ann->id, 'player_score' => 380, 'opponent_score' => 380]);
        Bingo::factory()->create(['date' => '2024-05-02', 'player_id' => $this->ann->id, 'word' => 'stoned', 'score' => 72]);
        Bingo::factory()->phoney()->create(['date' => '2024-05-02', 'player_id' => $this->bob->id, 'word' => 'zzzzzzz', 'score' => 90]);
        Rating::factory()->create(['player_id' => $this->ann->id, 'date' => '2024-05-02', 'starting_rating' => 1000, 'ending_rating' => 1015]);
        Rating::factory()->create(['player_id' => $this->bob->id, 'date' => '2024-05-02', 'starting_rating' => 1000, 'ending_rating' => 985]);
    }

    public function test_the_player_table_ranks_players_by_win_percentage(): void
    {
        $this->get(route('players.index', ['year' => 2024]))
            ->assertOk()
            ->assertSeeInOrder(['Ann Anderson', 'Bob Brown'])
            ->assertSee('1.5-0.0')
            ->assertSee('75.0%')
            ->assertSee('1015');
    }

    public function test_the_player_table_defaults_to_the_current_year_and_honours_the_minimum_games(): void
    {
        $this->get(route('players.index'))->assertOk()->assertSee('There are no statistics');

        $this->get(route('players.index', ['year' => 2024, 'min_games' => 5]))->assertOk()->assertSee('Minimum 5 games played');
    }

    public function test_the_year_must_be_valid(): void
    {
        $this->get(route('players.index', ['year' => 1900]))->assertSessionHasErrors('year');
        $this->get(route('players.show', [$this->ann, 'year' => 'abc']))->assertSessionHasErrors('year');
        $this->get(route('club', 3000))->assertSessionHasErrors('year');
    }

    public function test_a_player_page_shows_their_record_bingos_and_best_games(): void
    {
        $this->get(route('players.show', $this->ann))
            ->assertOk()
            ->assertSee('Ann Anderson')
            ->assertSee('1.5-0.0')
            ->assertSee('STONED (72)')
            ->assertSee('data-chart="rating"', false)
            ->assertSee('Bob Brown');

        $this->get(route('players.show', [$this->ann, 'year' => 2023]))->assertOk()->assertSee('For 2023');
    }

    public function test_a_player_page_shows_their_highest_scoring_bingos_and_phoney(): void
    {
        $this->get(route('players.show', $this->ann))
            ->assertSee('Highest Scoring Bingo')
            ->assertSee('Lowest Scoring Bingo')
            ->assertSee('Highest Scoring Phoney')
            ->assertDontSee('ZZZZZZZ');

        $this->get(route('players.show', $this->bob))->assertSee('ZZZZZZZ (90)');
    }

    public function test_the_head_to_head_picker_lists_opponents_in_a_datalist(): void
    {
        $this->get(route('players.show', $this->ann))
            ->assertSee('<datalist id="opponent-names">', false)
            ->assertSee('<option value="Bob Brown">', false)
            ->assertDontSee('<option value="Ann Anderson">', false);
    }

    public function test_the_player_sub_pages_list_games_bingos_and_ratings(): void
    {
        $this->get(route('players.games', $this->ann))->assertOk()->assertSee('02-May-2024')->assertSee('09-May-2024');
        $this->get(route('players.games', [$this->ann, 'year' => 2023]))->assertOk()->assertSee('No games to display');
        $this->get(route('players.bingos', $this->ann))->assertOk()->assertSee('STONED');
        $this->get(route('players.ratings', $this->ann))->assertOk()->assertSee('1015')->assertSee('+15');
    }

    public function test_the_head_to_head_fragment_summarises_games_between_two_players(): void
    {
        $this->get(route('players.versus', [$this->ann, $this->bob]))
            ->assertOk()
            ->assertSee('Winning Percentage')
            ->assertSee('75.0%')
            ->assertSee('02-May-2024');

        $this->get(route('players.versus', [$this->ann, $this->bob, 'year' => 2020]))->assertSee('No matching games');
    }

    public function test_the_club_page_totals_games_attendance_and_records(): void
    {
        $this->get(route('club'))
            ->assertOk()
            ->assertSee('Dates Played')
            ->assertSee('data-chart="attendance"', false)
            ->assertSee('Highest Individual Scores')
            ->assertSee('STONED');
    }

    public function test_the_club_year_is_part_of_the_path_and_the_old_query_string_redirects(): void
    {
        $this->assertSame(url('/club/2024'), route('club', 2024));

        $this->get('/club/2024')->assertOk()->assertSee('For 2024');
        $this->get('/club?year=2024')->assertRedirect('/club/2024')->assertStatus(301);
        $this->get('/club?year=1900')->assertSessionHasErrors('year');
    }

    public function test_the_club_record_tables_shade_winners_and_are_not_sortable(): void
    {
        $page = $this->get(route('club'))->assertOk();

        $page->assertSee('bg-green-100', false)->assertSee('bg-red-100', false)->assertDontSee('text-green-800', false);
        $this->assertStringNotContainsString('x-data="sortableTable"', $page->getContent());
    }

    public function test_phoney_bingos_get_a_red_row_and_grey_marks(): void
    {
        $page = $this->get(route('bingos.index'))->assertOk();

        $page->assertSee('<tr class="bg-red-100">', false)->assertSee('text-gray-400', false);
        $this->assertStringNotContainsString('sortableTable', $page->getContent());
    }

    public function test_the_game_night_summary_lists_each_game_once(): void
    {
        $this->get(route('club.summary', '2024-05-02'))
            ->assertOk()
            ->assertSee('Game Night Summary')
            ->assertSee('Ann Anderson')
            ->assertSee('1015');

        $this->get(route('club.summary', '2024-05-02'))->assertSeeInOrder(['All Games', 'Ann Anderson', '400', 'Bob Brown', '350']);
    }

    public function test_a_night_without_games_says_so_and_a_bad_date_is_not_found(): void
    {
        $this->get(route('club.summary', '2024-05-03'))->assertOk()->assertSee('There were no games on 03-May-2024');
        $this->get('/club/summary/2024-13-45')->assertNotFound();
        $this->get('/club/summary/yesterday')->assertNotFound();
    }

    public function test_the_bingo_page_shows_totals_common_words_and_charts(): void
    {
        $this->get(route('bingos.index'))
            ->assertOk()
            ->assertSee('Total Bingos Played')
            ->assertSee('1 (50.00%)')
            ->assertSee('ZZZZZZZ')
            ->assertSee('data-chart="letters"', false)
            ->assertSee('data-chart="tails"', false);

        $this->get(route('bingos.index', ['year' => 2023]))->assertOk()->assertSee('There are no statistics');
    }

    public function test_the_home_page_sidebar_summarises_the_latest_night(): void
    {
        Page::factory()->home()->create();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Last Week’s Statistics')
            ->assertSee('May 9, 2024')
            ->assertSee(route('club.summary', '2024-05-09'), false);
    }

    public function test_the_home_page_has_no_sidebar_before_any_games_exist(): void
    {
        Game::query()->update(['matching_game_id' => null]);
        Game::query()->delete();

        $this->get(route('home'))->assertOk()->assertDontSee('Last Week’s Statistics');
    }
}
