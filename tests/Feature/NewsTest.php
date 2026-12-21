<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_shows_the_three_latest_active_news_items(): void
    {
        Page::factory()->home()->create();
        foreach (['Oldest', 'Older', 'Newer', 'Newest'] as $i => $title) {
            News::factory()->create(['title' => $title, 'date' => now()->subDays(10 - $i)]);
        }
        News::factory()->inactive()->create(['title' => 'Hidden draft', 'date' => now()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Newest')->assertSee('Newer')->assertSee('Older')
            ->assertDontSee('Oldest')
            ->assertDontSee('Hidden draft');
    }

    public function test_the_archive_is_paginated_and_hides_inactive_items(): void
    {
        News::factory()->count(6)->create();
        News::factory()->inactive()->create(['title' => 'Hidden draft']);

        $this->get(route('news.index'))->assertOk()->assertDontSee('Hidden draft')->assertSee('page=2', false);
        $this->get(route('news.index', ['page' => 2]))->assertOk();
    }

    public function test_an_item_is_shown_with_its_author_and_rendered_markdown(): void
    {
        $author = User::factory()->create(['name' => 'Jo Author']);
        $news = News::factory()->create(['title' => 'Big News', 'body' => 'Some **bold** text.', 'author_id' => $author->id]);

        $this->get(route('news.show', [$news, $news->slug]))
            ->assertOk()
            ->assertSee('Jo Author')
            ->assertSee('<strong>bold</strong>', false);
    }

    public function test_a_wrong_or_missing_slug_redirects_to_the_canonical_address(): void
    {
        $news = News::factory()->create(['title' => 'Big News']);

        $this->get("/news/{$news->id}")->assertStatus(301)->assertRedirect(route('news.show', [$news, 'big-news']));
        $this->get("/news/{$news->id}/wrong")->assertStatus(301)->assertRedirect(route('news.show', [$news, 'big-news']));
    }

    public function test_inactive_items_are_only_visible_to_administrators(): void
    {
        $news = News::factory()->inactive()->create();

        $this->get(route('news.show', [$news, $news->slug]))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('news.show', [$news, $news->slug]))->assertOk()->assertSee('Inactive');
    }

    public function test_long_items_link_to_the_full_article(): void
    {
        $news = News::factory()->create(['body' => "One.\n\nTwo.\n\nThree is hidden in the summary."]);
        $short = News::factory()->create(['body' => "One.\n\nTwo."]);

        $this->get(route('news.index'))
            ->assertSee('Read more…', false)
            ->assertDontSee('Three is hidden');
        $this->assertTrue($news->hasMoreThanSummary());
        $this->assertFalse($short->hasMoreThanSummary());
    }
}
