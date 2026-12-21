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

    public function test_summaries_show_up_to_two_leading_paragraphs_and_stop_at_other_blocks(): void
    {
        $plain = News::factory()->create(['body' => "One.\n\nTwo.\n\nThree is hidden."]);
        $short = News::factory()->create(['body' => "One.\n\nTwo."]);
        $heading = News::factory()->create(['body' => "## Location\n\nA paragraph after the heading."]);
        $stopsEarly = News::factory()->create(['body' => "Intro.\n\n- a list\n- of things\n\nAfter the list."]);

        $this->assertStringContainsString('Two.', (string) $plain->summary_html);
        $this->assertStringNotContainsString('Three', (string) $plain->summary_html);
        $this->assertTrue($plain->hasMoreThanSummary());
        $this->assertFalse($short->hasMoreThanSummary());

        $this->assertSame('', (string) $heading->summary_html);
        $this->assertTrue($heading->hasMoreThanSummary());

        $this->assertStringContainsString('Intro.', (string) $stopsEarly->summary_html);
        $this->assertStringNotContainsString('a list', (string) $stopsEarly->summary_html);
        $this->assertTrue($stopsEarly->hasMoreThanSummary());
    }

    public function test_listings_do_not_show_the_author_or_an_empty_summary_but_the_item_does(): void
    {
        $author = User::factory()->create(['name' => 'Jo Author']);
        $news = News::factory()->create(['title' => 'Tournament', 'body' => "## Location\n\nSomewhere.", 'author_id' => $author->id]);

        $this->get(route('news.index'))
            ->assertSee('Tournament')
            ->assertSee('Read more…', false)
            ->assertDontSee('Jo Author')
            ->assertDontSee('Somewhere.');
        $this->get(route('home'))->assertDontSee('Jo Author');
        $this->get(route('news.show', [$news, $news->slug]))->assertSee('Jo Author')->assertSee('Somewhere.');
    }
}
