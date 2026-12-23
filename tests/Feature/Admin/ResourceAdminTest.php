<?php

namespace Tests\Feature\Admin;

use App\Models\Resource;
use App\Models\ResourceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResourceAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->actingAs(User::factory()->create());
    }

    public function test_the_page_lists_every_group_with_its_resources_including_private_and_hidden_ones(): void
    {
        $private = ResourceGroup::factory()->create(['name' => 'Secret stuff', 'is_private' => true]);
        Resource::factory()->for($private)->inactive()->create(['title' => 'Hidden thing']);

        $this->get(route('admin.resource-groups.index'))
            ->assertOk()
            ->assertSee('Secret stuff')
            ->assertSee('Private')
            ->assertSee('Hidden thing');
    }

    public function test_groups_are_added_last_and_can_be_moved_even_when_old_orders_have_gaps_or_ties(): void
    {
        $first = ResourceGroup::factory()->create(['sort_order' => 0]);
        $second = ResourceGroup::factory()->create(['sort_order' => 5]);
        $third = ResourceGroup::factory()->create(['sort_order' => 5]);

        $this->post(route('admin.resource-groups.store'), ['name' => 'Newest', 'is_private' => '0'])
            ->assertRedirect(route('admin.resource-groups.index'));
        $newest = ResourceGroup::where('name', 'Newest')->firstOrFail();
        $this->assertSame(6, $newest->sort_order);

        $this->patch(route('admin.resource-groups.move', [$newest, 'up']));
        $this->patch(route('admin.resource-groups.move', [$newest, 'up']));

        $this->assertSame(
            [$first->id, $newest->id, $second->id, $third->id],
            ResourceGroup::query()->ordered()->orderBy('id')->pluck('id')->all(),
        );

        $this->patch(route('admin.resource-groups.move', [$first, 'up']));
        $this->assertSame($first->id, ResourceGroup::query()->ordered()->value('id'));
    }

    public function test_a_group_can_be_edited_and_an_empty_group_deleted(): void
    {
        $group = ResourceGroup::factory()->create(['is_private' => false]);

        $this->put(route('admin.resource-groups.update', $group), ['name' => 'Renamed', 'is_private' => '1']);
        $this->assertTrue($group->fresh()->is_private);

        $this->delete(route('admin.resource-groups.destroy', $group))->assertSessionHas('success');
        $this->assertModelMissing($group);
    }

    public function test_a_group_with_resources_cannot_be_deleted(): void
    {
        $group = ResourceGroup::factory()->create();
        Resource::factory()->for($group)->create();

        $this->delete(route('admin.resource-groups.destroy', $group))->assertSessionHas('error');

        $this->assertModelExists($group);
    }

    public function test_a_link_can_be_added_and_a_missing_scheme_becomes_https(): void
    {
        $group = ResourceGroup::factory()->create();

        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Scrabble news', 'description' => '', 'url' => 'example.com/news', 'is_active' => '1',
        ])->assertRedirect(route('admin.resource-groups.index'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('resources', [
            'resource_group_id' => $group->id, 'title' => 'Scrabble news', 'url' => 'https://example.com/news', 'description' => '',
        ]);
    }

    public function test_a_file_can_be_uploaded_and_downloaded_under_its_own_name(): void
    {
        $group = ResourceGroup::factory()->create();

        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Rules', 'is_active' => '1',
            'file'  => UploadedFile::fake()->createWithContent('rules.pdf', 'pdf bytes'),
        ])->assertSessionHasNoErrors();

        $resource = Resource::firstOrFail();
        $this->assertTrue($resource->isFile());
        $this->assertSame('rules.pdf', $resource->fileName());
        Storage::disk('local')->assertExists($resource->filePath());

        $this->get($resource->address())->assertOk()->assertDownload('rules.pdf');
    }

    public function test_uploads_are_limited_to_two_megabytes(): void
    {
        $group = ResourceGroup::factory()->create();

        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Big', 'file' => UploadedFile::fake()->create('big.pdf', 2049),
        ])->assertSessionHasErrors('file');

        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Fits', 'file' => UploadedFile::fake()->create('fits.pdf', 2048),
        ])->assertSessionHasNoErrors();
    }

    public function test_a_resource_needs_a_link_or_a_file_but_not_both(): void
    {
        $group = ResourceGroup::factory()->create();

        $this->post(route('admin.resource-groups.resources.store', $group), ['title' => 'Nothing'])
            ->assertSessionHasErrors('url');

        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Both', 'url' => 'https://example.com', 'file' => UploadedFile::fake()->create('a.txt', 1),
        ])->assertSessionHasErrors('url');

        $this->assertDatabaseCount('resources', 0);
    }

    public function test_replacing_a_file_with_a_link_or_another_file_removes_the_old_file(): void
    {
        $group = ResourceGroup::factory()->create();
        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Doc', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'one'),
        ]);
        $resource = Resource::firstOrFail();
        $firstPath = $resource->filePath();

        $this->put(route('admin.resources.update', $resource), [
            'title' => 'Doc', 'resource_group_id' => $group->id, 'file' => UploadedFile::fake()->createWithContent('two.txt', 'two'),
        ])->assertSessionHasNoErrors();

        $resource->refresh();
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($resource->filePath());
        $this->assertSame('two.txt', $resource->fileName());

        $secondPath = $resource->filePath();
        $this->put(route('admin.resources.update', $resource), [
            'title' => 'Doc', 'resource_group_id' => $group->id, 'url' => 'https://example.com/doc',
        ])->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($secondPath);
        $this->assertFalse($resource->fresh()->isFile());
    }

    public function test_editing_without_a_new_link_or_file_keeps_the_existing_file(): void
    {
        $group = ResourceGroup::factory()->create();
        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Doc', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'one'),
        ]);
        $resource = Resource::firstOrFail();

        $this->put(route('admin.resources.update', $resource), ['title' => 'Renamed', 'resource_group_id' => $group->id])
            ->assertSessionHasNoErrors();

        $this->assertSame('Renamed', $resource->fresh()->title);
        Storage::disk('local')->assertExists($resource->filePath());
    }

    public function test_deleting_a_resource_deletes_its_file(): void
    {
        $group = ResourceGroup::factory()->create();
        $this->post(route('admin.resource-groups.resources.store', $group), [
            'title' => 'Doc', 'file' => UploadedFile::fake()->createWithContent('one.txt', 'one'),
        ]);
        $resource = Resource::firstOrFail();
        $path = $resource->filePath();

        $this->delete(route('admin.resources.destroy', $resource))->assertSessionHas('success');

        $this->assertModelMissing($resource);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_resources_move_within_their_group_and_can_change_group(): void
    {
        $group = ResourceGroup::factory()->create();
        $other = ResourceGroup::factory()->create();
        $a = Resource::factory()->for($group)->create(['sort_order' => 10]);
        $b = Resource::factory()->for($group)->create(['sort_order' => 20]);
        $elsewhere = Resource::factory()->for($other)->create(['sort_order' => 15]);

        $this->patch(route('admin.resources.move', [$b, 'up']));

        $this->assertSame([$b->id, $a->id], $group->resources()->pluck('id')->all());
        $this->assertSame(15, $elsewhere->fresh()->sort_order);

        $this->put(route('admin.resources.update', $a), ['title' => $a->title, 'url' => $a->url, 'resource_group_id' => $other->id]);

        $this->assertSame($other->id, $a->fresh()->resource_group_id);
        $this->assertSame($elsewhere->id, $other->resources()->first()->id);
        $this->assertSame($a->id, $other->resources()->reorder('sort_order', 'desc')->value('id'));
    }
}
