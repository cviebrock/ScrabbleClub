<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_renders_markdown_from_the_pages_table(): void
    {
        Page::factory()->create(['uri' => 'about', 'title' => 'About the Club', 'body' => "## Location\n\nCome play."]);

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('About the Club')
            ->assertSee('<h2>Location</h2>', false);
    }

    public function test_pages_are_found_by_uri_and_footer_links_to_the_privacy_page(): void
    {
        Page::factory()->create(['uri' => 'privacy', 'title' => 'Privacy Policy', 'body' => 'We keep nothing.']);

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('We keep nothing.')
            ->assertSee(route('pages.show', 'privacy'), false);
    }

    public function test_missing_pages_show_the_not_found_page_inside_the_layout(): void
    {
        $this->get('/no-such-page')
            ->assertNotFound()
            ->assertSee('Page not found')
            ->assertSee('Scrabble Club Portal Software');

        $this->get(route('about'))->assertNotFound();
    }

    public function test_editing_the_home_page_clears_its_cache(): void
    {
        $page = Page::factory()->home()->create(['title' => 'Before']);
        $this->assertSame('Before', Page::home()->title);
        $this->assertTrue(Cache::has('page.home'));

        $page->update(['title' => 'After']);

        $this->assertFalse(Cache::has('page.home'));
        $this->assertSame('After', Page::home()->title);
    }

    public function test_the_home_page_survives_a_cache_store_that_serialises(): void
    {
        config(['cache.default' => 'database']);
        Page::factory()->home()->create(['title' => 'Cached']);

        Page::home();

        $this->assertSame('Cached', Page::home()->title);
        $this->get(route('home'))->assertOk()->assertSee('Cached');
    }

    public function test_a_page_with_a_sidebar_shows_it_beside_the_body(): void
    {
        Page::factory()->create(['uri' => 'about', 'body' => 'Main text.', 'sidebar' => "**Find us**\n\n<iframe src=\"https://maps.google.com/?output=embed\"></iframe>"]);

        $this->get(route('about'))
            ->assertOk()
            ->assertSee('Main text.')
            ->assertSee('<aside class="markdown sidebar md:col-span-5">', false)
            ->assertSee('<strong>Find us</strong>', false)
            ->assertSee('<iframe src="https://maps.google.com/?output=embed"></iframe>', false);
    }

    public function test_a_page_without_a_sidebar_is_full_width(): void
    {
        Page::factory()->create(['uri' => 'privacy', 'sidebar' => "  \n"]);

        $this->get('/privacy')->assertOk()->assertDontSee('<aside', false)->assertDontSee('md:grid-cols-12', false);
    }

    public function test_the_home_page_never_shows_a_sidebar(): void
    {
        Page::factory()->home()->create(['sidebar' => 'Should not show']);

        $this->get(route('home'))->assertOk()->assertDontSee('Should not show');
        $this->assertNull(Page::home()->sidebar_html);
    }
}
