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
            ->assertSee(route('resources.download', $file), false)
            ->assertSee('https://example.com/b', false)
            ->assertDontSee('Retired');
    }

    public function test_private_groups_are_only_listed_to_administrators(): void
    {
        ResourceGroup::factory()->private()->create(['name' => 'Committee Minutes']);

        $this->get(route('resources.index'))->assertDontSee('Committee Minutes');
        $this->actingAs(User::factory()->create())->get(route('resources.index'))->assertSee('Committee Minutes');
    }

    public function test_a_public_file_downloads_with_its_original_name(): void
    {
        Storage::fake('local');
        $resource = Resource::factory()->file('Rankings.pdf')->create(['url' => 'file://abc123/Rankings.pdf']);
        Storage::disk('local')->put('resources/abc123', 'pdf contents');

        $this->get(route('resources.download', $resource))
            ->assertOk()
            ->assertDownload('Rankings.pdf');
    }

    public function test_private_files_need_a_login(): void
    {
        Storage::fake('local');
        $group = ResourceGroup::factory()->private()->create();
        $resource = Resource::factory()->for($group)->create(['url' => 'file://abc123/Minutes.pdf']);
        Storage::disk('local')->put('resources/abc123', 'secret');

        $this->get(route('resources.download', $resource))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('resources.download', $resource))->assertOk()->assertDownload('Minutes.pdf');
    }

    public function test_downloads_of_links_inactive_resources_and_missing_files_are_not_found(): void
    {
        Storage::fake('local');

        $this->get(route('resources.download', Resource::factory()->link()->create()))->assertNotFound();
        $this->get(route('resources.download', Resource::factory()->file()->inactive()->create()))->assertNotFound();
        $this->get(route('resources.download', Resource::factory()->file()->create()))->assertNotFound();
    }

    public function test_old_addresses_redirect_permanently(): void
    {
        $resource = Resource::factory()->file('x.pdf')->create();

        $this->get('/about/resources')->assertStatus(301)->assertRedirect('/resources');
        $this->get('/logout')->assertStatus(301)->assertRedirect('/');
        $this->get("/download/{$resource->id}/token/x.pdf")->assertStatus(301)->assertRedirect(route('resources.download', $resource));
    }
}
