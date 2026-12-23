<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\News;
use App\Models\Player;
use App\Models\Word;
use App\Queries\SitemapUrls;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    private int $thisYear;

    private int $lastYear;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->thisYear = config('scrabble.current_year');
        $this->lastYear = $this->thisYear - 1;
    }

    /**
     * The sitemap's entries keyed by address.
     *
     * @return array<string, array<string, string>>
     */
    private function entries(): array
    {
        $xml = simplexml_load_string((string) $this->get(route('sitemap'))->assertOk()->getContent());

        $this->assertNotFalse($xml);

        $entries = [];

        foreach ($xml->url as $url) {
            $entries[(string) $url->loc] = array_map(strval(...), (array) $url);
        }

        return $entries;
    }

    public function test_the_sitemap_is_xml_listing_the_fixed_pages_of_the_site(): void
    {
        $response = $this->get(route('sitemap'))->assertOk();

        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', (string) $response->getContent());
        $this->assertStringContainsString('application/xml', (string) $response->headers->get('Content-Type'));

        $entries = $this->entries();

        $this->assertSame(['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'], $entries[route('home')]);
        $this->assertSame('monthly', $entries[route('about')]['changefreq']);
        $this->assertSame('yearly', $entries[route('pages.show', 'privacy')]['changefreq']);
        $this->assertSame('0.5', $entries[route('resources.index')]['priority']);
        $this->assertArrayHasKey(route('news.index'), $entries);
        $this->assertArrayHasKey(route('club'), $entries);
        $this->assertArrayHasKey(route('bingos.index'), $entries);
        $this->assertArrayHasKey(route('word-lists.index'), $entries);

        foreach (Word::COMMON_STEMS as $stem) {
            $this->assertSame('0.2', $entries[route('word-lists.stem', $stem)]['priority']);
        }
    }

    public function test_active_news_is_listed_with_its_slug_and_inactive_news_is_not(): void
    {
        $news = News::factory()->create(['title' => 'Spring Tournament']);
        $hidden = News::factory()->inactive()->create(['title' => 'Secret Draft']);

        $entries = $this->entries();

        $this->assertArrayHasKey(route('news.show', [$news, 'spring-tournament']), $entries);
        $this->assertSame($news->updated_at->toDateString(), $entries[route('news.show', [$news, 'spring-tournament'])]['lastmod']);
        $this->assertArrayNotHasKey(route('news.show', [$hidden, 'secret-draft']), $entries);
    }

    public function test_older_news_changes_less_often_and_matters_less(): void
    {
        $ages = ['year' => now()->subYears(2), 'months' => now()->subMonths(3), 'weeks' => now()->subDays(20), 'days' => now()->subDays(2)];
        $items = array_map(fn ($date): News => News::factory()->create(['date' => $date]), $ages);

        $entries = (new SitemapUrls)->all();
        $byLoc = array_column($entries, null, 'loc');

        $expected = ['year' => ['yearly', '0.2'], 'months' => ['monthly', '0.4'], 'weeks' => ['weekly', '0.6'], 'days' => ['daily', '0.8']];

        foreach ($expected as $key => [$frequency, $priority]) {
            $entry = $byLoc[route('news.show', [$items[$key], $items[$key]->slug])];

            $this->assertSame([$frequency, $priority], [$entry['changefreq'] ?? null, $entry['priority'] ?? null], $key);
        }
    }

    public function test_each_year_is_listed_for_the_club_the_players_and_the_bingos(): void
    {
        $entries = $this->entries();

        foreach (range(config('scrabble.first_year'), $this->thisYear) as $year) {
            $this->assertArrayHasKey(route('club', $year), $entries);
            $this->assertArrayHasKey(route('players.index', ['year' => $year]), $entries);
            $this->assertArrayHasKey(route('bingos.index', ['year' => $year]), $entries);
        }
    }

    public function test_a_year_that_is_not_over_is_last_modified_today_and_a_finished_year_on_its_last_day(): void
    {
        $entries = $this->entries();

        $this->assertSame(now()->toDateString(), $entries[route('club', $this->thisYear)]['lastmod']);
        $this->assertSame("{$this->lastYear}-12-31", $entries[route('club', $this->lastYear)]['lastmod']);
    }

    public function test_bingo_years_that_are_over_have_a_low_priority_and_the_current_year_has_neither_date_nor_priority(): void
    {
        $entries = $this->entries();

        $this->assertSame(['loc' => route('bingos.index', ['year' => $this->thisYear])], $entries[route('bingos.index', ['year' => $this->thisYear])]);
        $this->assertSame(['lastmod' => "{$this->lastYear}-12-31", 'priority' => '0.2'], array_diff_key($entries[route('bingos.index', ['year' => $this->lastYear])], ['loc' => 1]));
    }

    public function test_the_players_table_of_a_year_is_last_modified_on_that_years_last_game_and_the_current_year_matters_more(): void
    {
        Game::factory()->matched()->create(['date' => "{$this->lastYear}-03-02"]);
        Game::factory()->matched()->create(['date' => "{$this->lastYear}-09-14"]);

        $entries = $this->entries();

        $this->assertSame("{$this->lastYear}-09-14", $entries[route('players.index', ['year' => $this->lastYear])]['lastmod']);
        $this->assertArrayNotHasKey('lastmod', $entries[route('players.index', ['year' => $this->lastYear - 1])]);
        $this->assertSame('0.8', $entries[route('players.index', ['year' => $this->thisYear])]['priority']);
        $this->assertArrayNotHasKey('priority', $entries[route('players.index', ['year' => $this->lastYear])]);
    }

    public function test_every_page_of_a_player_is_listed_for_all_time_and_for_each_year_they_played(): void
    {
        $ann = Player::factory()->create();
        $bob = Player::factory()->create();
        $idle = Player::factory()->create();

        Game::factory()->matched()->create(['date' => "{$this->lastYear}-03-02", 'player_id' => $ann->id, 'opponent_id' => $bob->id]);
        Game::factory()->matched()->create(['date' => "{$this->thisYear}-01-09", 'player_id' => $ann->id, 'opponent_id' => $bob->id]);

        $entries = $this->entries();

        foreach (['players.show', 'players.games', 'players.bingos', 'players.ratings'] as $name) {
            $this->assertArrayHasKey(route($name, $ann), $entries);
            $this->assertArrayHasKey(route($name, [$ann, 'year' => $this->lastYear]), $entries);
            $this->assertArrayHasKey(route($name, [$ann, 'year' => $this->thisYear]), $entries);
            $this->assertArrayNotHasKey(route($name, [$ann, 'year' => $this->lastYear - 1]), $entries);
            $this->assertArrayNotHasKey(route($name, $idle), $entries);
        }

        $this->assertArrayHasKey(route('players.show', $bob), $entries);
    }

    public function test_each_night_with_complete_games_is_listed_but_a_night_still_being_entered_is_not(): void
    {
        Game::factory()->matched()->create(['date' => "{$this->lastYear}-03-02"]);
        Game::factory()->create(['date' => "{$this->lastYear}-03-09"]);

        $entries = $this->entries();

        $this->assertSame("{$this->lastYear}-03-02", $entries[route('club.summary', "{$this->lastYear}-03-02")]['lastmod']);
        $this->assertArrayNotHasKey(route('club.summary', "{$this->lastYear}-03-09"), $entries);
    }

    public function test_the_built_sitemap_is_reused_until_it_expires(): void
    {
        $first = News::factory()->create(['title' => 'First Item']);
        $response = $this->get(route('sitemap'))->assertOk();

        $this->assertStringContainsString('max-age=', $response->headers->get('Cache-Control'));
        $this->assertNotNull($response->headers->get('Last-Modified'));

        $second = News::factory()->create(['title' => 'Second Item']);

        $this->assertArrayNotHasKey(route('news.show', [$second, 'second-item']), $this->entries());

        Cache::forget('page.sitemap');

        $this->assertArrayHasKey(route('news.show', [$first, 'first-item']), $this->entries());
        $this->assertArrayHasKey(route('news.show', [$second, 'second-item']), $this->entries());
    }
}
