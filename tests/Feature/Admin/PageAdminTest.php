<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\TestCase;

class PageAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_the_home_page_can_be_edited_and_the_site_adds_the_find_out_more_link(): void
    {
        $page = Page::factory()->create(['uri' => 'home', 'title' => 'Old', 'body' => 'Old text.']);

        $this->get(route('admin.pages.edit', 'home'))->assertOk()->assertSee('Old text.')->assertSee('added after the text automatically');

        $this->put(route('admin.pages.update', 'home'), ['title' => 'Club Home', 'body' => 'We play on **Thursdays**.'])
            ->assertRedirect(route('admin.housekeeping'))
            ->assertSessionHas('success');

        $this->assertSame('Club Home', $page->fresh()->title);

        $this->get(route('home'))
            ->assertSee('Club Home')
            ->assertSee('<strong>Thursdays</strong>', false)
            ->assertSee('<a href="' . route('about') . '">Find out more …</a>', false);
    }

    public function test_the_find_out_more_link_follows_the_text_in_the_same_paragraph(): void
    {
        $page = Page::factory()->make(['body' => 'We play on Thursdays.']);

        $this->assertStringContainsString('<p>We play on Thursdays. <a href="/about">Find out more</a></p>', (string) $page->bodyHtmlWith('[Find out more](/about)'));
    }

    public function test_the_about_and_privacy_pages_can_be_edited(): void
    {
        Page::factory()->create(['uri' => 'about', 'title' => 'About the Club', 'body' => 'Old about.']);
        Page::factory()->create(['uri' => 'privacy', 'title' => 'Privacy Policy', 'body' => 'Not written.']);

        $this->put(route('admin.pages.update', 'about'), ['title' => 'About Us', 'body' => '## Where'])->assertRedirect();
        $this->put(route('admin.pages.update', 'privacy'), ['title' => 'Privacy', 'body' => 'We keep little.'])->assertRedirect();

        $this->get(route('about'))->assertSee('About Us')->assertSee('<h2>Where</h2>', false);
        $this->get('/privacy')->assertSee('We keep little.');
    }

    public function test_the_title_and_text_are_required(): void
    {
        Page::factory()->create(['uri' => 'about']);

        $this->put(route('admin.pages.update', 'about'), ['title' => '', 'body' => ''])->assertSessionHasErrors(['title', 'body']);
    }

    public function test_only_the_standard_pages_can_be_edited(): void
    {
        Page::factory()->create(['uri' => 'secret']);

        $this->get('/admin/pages/secret/edit')->assertNotFound();
        $this->put('/admin/pages/secret', ['title' => 'x', 'body' => 'y'])->assertNotFound();
    }

    public function test_editing_the_home_page_clears_its_cache(): void
    {
        Page::factory()->create(['uri' => 'home', 'title' => 'Before', 'body' => 'Text']);
        $this->get(route('home'))->assertSee('Before');
        $this->assertTrue(Cache::has('page.home'));

        $this->put(route('admin.pages.update', 'home'), ['title' => 'After', 'body' => 'Text'])->assertRedirect();

        $this->get(route('home'))->assertSee('After')->assertDontSee('Before');
    }

    public function test_the_editor_previews_pages_with_raw_html_allowed(): void
    {
        Livewire::test('markdown-editor', ['isPage' => true])
            ->set('body', 'A <em>word</em>')
            ->assertSeeHtml('<em>word</em>');
    }

    public function test_the_about_and_privacy_pages_can_have_a_sidebar(): void
    {
        Page::factory()->create(['uri' => 'about']);
        Page::factory()->create(['uri' => 'privacy']);

        $this->get(route('admin.pages.edit', 'about'))->assertOk()->assertSee('Sidebar');
        $this->get(route('admin.pages.edit', 'privacy'))->assertOk()->assertSee('Sidebar');

        $this->put(route('admin.pages.update', 'about'), ['title' => 'About', 'body' => 'Body.', 'sidebar' => '![Plan](https://example.com/plan.png)'])
            ->assertSessionHasNoErrors();

        $this->assertSame('![Plan](https://example.com/plan.png)', Page::query()->where('uri', 'about')->value('sidebar'));
        $this->get(route('about'))->assertSee('<img src="https://example.com/plan.png" alt="Plan"', false);
    }

    public function test_the_home_page_cannot_have_a_sidebar(): void
    {
        Page::factory()->home()->create();

        $this->get(route('admin.pages.edit', 'home'))->assertOk()->assertDontSee('Sidebar');

        $this->put(route('admin.pages.update', 'home'), ['title' => 'Home', 'body' => 'Text', 'sidebar' => 'Nope'])
            ->assertSessionHasErrors('sidebar');
    }

    public function test_a_blank_sidebar_is_saved_as_null(): void
    {
        $page = Page::factory()->create(['uri' => 'about', 'sidebar' => 'Old']);

        $this->put(route('admin.pages.update', 'about'), ['title' => 'About', 'body' => 'Body.', 'sidebar' => ''])->assertRedirect();

        $this->assertNull($page->fresh()->sidebar);
    }

    public function test_the_sidebar_preview_is_narrow_like_the_public_sidebar(): void
    {
        Livewire::test('markdown-editor', ['isPage' => true, 'narrow' => true])
            ->set('body', '<iframe src="https://maps.google.com/?output=embed"></iframe>')
            ->assertSeeHtml('<iframe src="https://maps.google.com/?output=embed"></iframe>')
            ->assertSeeHtml('max-w-[24.5rem]');

        Livewire::test('markdown-editor', ['isPage' => true])->set('body', 'Text')->assertDontSeeHtml('max-w-[24.5rem]');
    }
}
