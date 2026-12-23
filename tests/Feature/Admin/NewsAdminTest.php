<?php

namespace Tests\Feature\Admin;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NewsAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->actingAs($this->admin);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validInput(array $overrides = []): array
    {
        return array_merge([
            'author_id' => $this->admin->id,
            'date'      => '2026-11-05',
            'title'     => 'A tournament',
            'body'      => 'Some **news**.',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_the_list_includes_unpublished_items(): void
    {
        News::factory()->inactive()->create(['title' => 'Draft item']);

        $this->get(route('admin.news.index'))->assertOk()->assertSee('Draft item');
    }

    public function test_a_news_item_can_be_added(): void
    {
        $this->post(route('admin.news.store'), $this->validInput())
            ->assertRedirect(route('admin.news.index'));

        $this->assertDatabaseHas('news', ['title' => 'A tournament', 'author_id' => $this->admin->id, 'is_active' => true]);
    }

    public function test_the_form_defaults_to_the_current_admin_as_author(): void
    {
        $this->get(route('admin.news.create'))
            ->assertOk()
            ->assertSee('<option value="' . $this->admin->id . '" selected>', false);
    }

    public function test_every_field_is_required_and_the_author_must_exist(): void
    {
        $this->post(route('admin.news.store'), ['author_id' => 9999])
            ->assertSessionHasErrors(['author_id', 'date', 'title', 'body']);
    }

    public function test_a_news_item_can_be_edited_and_unpublished(): void
    {
        $news = News::factory()->create(['fb_album' => 'keep-me']);

        $this->put(route('admin.news.update', $news), $this->validInput(['title' => 'New title', 'is_active' => '0']))
            ->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertSame('New title', $news->title);
        $this->assertFalse($news->is_active);
        $this->assertSame('keep-me', $news->fb_album);
    }

    public function test_a_news_item_can_be_deleted(): void
    {
        $news = News::factory()->create();

        $this->delete(route('admin.news.destroy', $news))->assertRedirect(route('admin.news.index'));

        $this->assertModelMissing($news);
    }

    public function test_the_markdown_editor_previews_what_is_typed(): void
    {
        Livewire::test('markdown-editor', ['body' => 'Hello'])
            ->assertSee('Hello')
            ->set('body', 'Some **bold** words')
            ->assertSeeHtml('<strong>bold</strong>');

        Livewire::test('markdown-editor')->assertSee('Nothing to preview yet.');
    }
}
