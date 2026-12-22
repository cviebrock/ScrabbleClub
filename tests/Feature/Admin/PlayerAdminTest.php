<?php

namespace Tests\Feature\Admin;

use App\Models\Bingo;
use App\Models\Game;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_the_list_shows_players_alphabetically_with_their_counts(): void
    {
        Player::factory()->create(['firstname' => 'Zed', 'lastname' => 'Zimmer']);
        $ann = Player::factory()->create(['firstname' => 'Ann', 'lastname' => 'Anderson']);
        Bingo::factory()->for($ann)->count(2)->create();

        $this->get(route('admin.players.index'))
            ->assertOk()
            ->assertSeeInOrder(['Anderson', 'Zimmer'])
            ->assertSee('sortableTable({ column: 0, descending: false })', false)
            ->assertSee('aria-sort="ascending"', false);
    }

    public function test_a_player_can_be_added(): void
    {
        $this->post(route('admin.players.store'), ['firstname' => 'Ann', 'lastname' => 'Anderson', 'email' => '', 'initial_rating' => 900])
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('players', ['firstname' => 'Ann', 'lastname' => 'Anderson', 'email' => null, 'initial_rating' => 900]);
    }

    public function test_the_new_player_form_suggests_the_club_default_initial_rating(): void
    {
        config(['scrabble.initial_rating' => 1000]);

        $this->get(route('admin.players.create'))
            ->assertOk()
            ->assertSee('name="initial_rating"', false)
            ->assertSee('value="1000"', false);
    }

    public function test_the_initial_rating_must_be_a_sensible_number(): void
    {
        foreach (['', 'abc', -1, 5000] as $rating) {
            $this->post(route('admin.players.store'), ['firstname' => 'Ann', 'lastname' => 'Anderson', 'initial_rating' => $rating])
                ->assertSessionHasErrors('initial_rating');
        }
    }

    public function test_names_are_required_and_email_must_be_unique(): void
    {
        Player::factory()->create(['email' => 'taken@example.com']);

        $this->post(route('admin.players.store'), ['email' => 'taken@example.com'])
            ->assertSessionHasErrors(['firstname', 'lastname', 'email']);
    }

    public function test_a_player_can_be_edited_and_keep_their_own_email(): void
    {
        $player = Player::factory()->create(['email' => 'ann@example.com']);

        $this->put(route('admin.players.update', $player), ['firstname' => 'Annie', 'lastname' => $player->lastname, 'email' => 'ann@example.com', 'initial_rating' => 1100])
            ->assertRedirect(route('admin.players.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Annie', $player->fresh()->firstname);
        $this->assertSame(1100, $player->fresh()->initial_rating);
    }

    public function test_a_player_without_results_can_be_deleted(): void
    {
        $player = Player::factory()->create();

        $this->delete(route('admin.players.destroy', $player))->assertSessionHas('success');

        $this->assertModelMissing($player);
    }

    public function test_a_player_with_games_cannot_be_deleted(): void
    {
        $game = Game::factory()->matched()->create();

        $this->delete(route('admin.players.destroy', $game->player))->assertSessionHas('error');

        $this->assertModelExists($game->player);
    }
}
