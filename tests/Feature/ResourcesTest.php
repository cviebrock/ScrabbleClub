<?php

namespace Tests\Feature;

use App\Models\Resource;
use App\Models\ResourceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_groups_list_their_active_links_and_files_in_order(): void
    {
        $group = ResourceGroup::factory()->create(['name' => 'Rules']);
        Resource::factory()->for($group)->link()->create(['title' => 'Second', 'url' => 'https://example.com/b', 'sort_order' => 2]);
        $file = Resource::factory()->for($group)->file('Rankings.pdf')->create(['title' => 'First', 'sort_order' => 1]);
        Resource::factory()->for($group)->inactive()->create(['title' => 'Retired']);

        $this->get(route('resources.index'))
            ->assertOk()
            ->assertSeeInOrder(['Rules', 'First', 'Second'])
            ->assertSee($file->address(), false)
            ->assertSee('https://example.com/b', false)
            ->assertDontSee('Retired');
    }

    public function test_private_groups_are_hidden_from_the_page_even_for_administrators(): void
    {
        ResourceGroup::factory()->private()->create(['name' => 'Private Downloads']);

        $this->get(route('resources.index'))->assertDontSee('Private Downloads');
        $this->actingAs(User::factory()->create())->get(route('resources.index'))->assertDontSee('Private Downloads');
    }

    public function test_old_addresses_redirect_permanently(): void
    {
        $this->get('/about/resources')->assertStatus(301)->assertRedirect('/resources');
        $this->get('/logout')->assertStatus(301)->assertRedirect('/');
    }

    public function test_a_private_image_is_shown_from_its_secret_address(): void
    {
        Storage::fake('local');
        $resource = Resource::factory()->for(ResourceGroup::factory()->private())->create(['url' => 'file://abc123/Court Photo.png']);
        Storage::disk('local')->put('resources/abc123', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));

        $this->assertSame(url("/download/{$resource->id}/abc123/Court%20Photo.png"), $resource->address());

        $this->get("/download/{$resource->id}/abc123/Court%20Photo.png")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Disposition', 'inline; filename="Court Photo.png"');
    }

    public function test_other_file_types_from_the_secret_address_are_downloads(): void
    {
        Storage::fake('local');
        $resource = Resource::factory()->file('Rankings.pdf')->create(['url' => 'file://abc123/Rankings.pdf']);
        Storage::disk('local')->put('resources/abc123', 'pdf contents');

        $this->get($resource->address())->assertOk()->assertDownload('Rankings.pdf');
    }

    public function test_the_secret_address_needs_the_right_token_and_name_and_an_active_file(): void
    {
        Storage::fake('local');
        $resource = Resource::factory()->file('Rankings.pdf')->create(['url' => 'file://abc123/Rankings.pdf']);
        Storage::disk('local')->put('resources/abc123', 'pdf contents');

        $this->get("/download/{$resource->id}/wrong/Rankings.pdf")->assertNotFound();
        $this->get("/download/{$resource->id}/abc123/Other.pdf")->assertNotFound();
        $this->get("/download/{$resource->id}/wrong/Rankings.pdf")->assertNotFound();

        $resource->update(['is_active' => false]);
        $this->get("/download/{$resource->id}/abc123/Rankings.pdf")->assertNotFound();

        $missing = Resource::factory()->file('Gone.pdf')->create(['url' => 'file://nofile/Gone.pdf']);
        $this->get($missing->address())->assertNotFound();

        $link = Resource::factory()->link()->create();
        $this->get("/download/{$link->id}/abc123/Rankings.pdf")->assertNotFound();
    }

    public function test_the_resource_list_in_the_admin_shows_each_resources_address(): void
    {
        $group = ResourceGroup::factory()->private()->create();
        $file = Resource::factory()->for($group)->create(['url' => 'file://abc123/Court.png']);
        $link = Resource::factory()->for($group)->link()->create(['url' => 'https://example.com/b']);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.resource-groups.index'))
            ->assertOk()
            ->assertSee(url("/download/{$file->id}/abc123/Court.png"), false)
            ->assertSee('https://example.com/b', false);
    }
}
