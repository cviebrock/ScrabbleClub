<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Player;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LegacyRedirectsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function redirects(): array
    {
        return [
            'player details'             => ['/players/details/7', '/players/7'],
            'player details with a year' => ['/players/details/7?year=2024', '/players/7?year=2024'],
            'player games'               => ['/players/games/7?year=2023', '/players/7/games?year=2023'],
            'player bingos'              => ['/players/bingos/7', '/players/7/bingos'],
            'player ratings'             => ['/players/ratings/7?year=2022', '/players/7/ratings?year=2022'],
            'news item'                  => ['/news/item/3', '/news/3'],
            'news item with a slug'      => ['/news/item/3/a-title', '/news/3/a-title'],
            'login'                      => ['/home/login', '/login'],
            'home'                       => ['/home', '/'],
            'home index'                 => ['/home/index', '/'],
            'players index'              => ['/players/index?year=2020&min_games=5', '/players?year=2020&min_games=5'],
            'club index'                 => ['/club/index?year=2020', '/club/2020'],
            'bingo index'                => ['/bingo/index?year=2020', '/bingo?year=2020'],
            'news index'                 => ['/news/index?page=2', '/news?page=2'],
            'word lists index'           => ['/wordlists/index', '/wordlists'],
            'about index'                => ['/about/index', '/about'],
        ];
    }

    #[DataProvider('redirects')]
    public function test_old_addresses_redirect_permanently_to_the_new_ones(string $old, string $new): void
    {
        $this->get($old)->assertStatus(301)->assertRedirect($new);
    }

    public function test_a_redirected_player_page_ends_on_the_player(): void
    {
        $player = Player::factory()->create();

        $this->followingRedirects()->get("/players/details/{$player->id}")->assertOk()->assertSee($player->full_name);
    }

    public function test_a_redirected_news_item_ends_on_the_item(): void
    {
        $news = News::factory()->create(['title' => 'Grand Final']);

        $this->followingRedirects()->get("/news/item/{$news->id}")->assertOk()->assertSee('Grand Final');
    }

    public function test_addresses_that_did_not_change_still_work(): void
    {
        $this->get('/players')->assertOk();
        $this->get('/club')->assertOk();
        $this->get('/news')->assertOk();
    }

    public function test_the_unfinished_old_slug_page_is_not_redirected(): void
    {
        $this->get('/players/slug/ann-anderson')->assertNotFound();
    }
}
