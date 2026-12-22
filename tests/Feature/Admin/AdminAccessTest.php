<?php

namespace Tests\Feature\Admin;

use App\Models\Bingo;
use App\Models\News;
use App\Models\Player;
use App\Models\Resource;
use App\Models\ResourceGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page_from_every_admin_section(): void
    {
        $player = Player::factory()->create();
        $news = News::factory()->create();
        $group = ResourceGroup::factory()->create();
        $resource = Resource::factory()->for($group)->create();
        $bingo = Bingo::factory()->for($player)->create();

        foreach ([
            route('admin.players.index'),
            route('admin.players.create'),
            route('admin.players.edit', $player),
            route('admin.news.index'),
            route('admin.news.edit', $news),
            route('admin.resource-groups.index'),
            route('admin.resource-groups.resources.create', $group),
            route('admin.resources.edit', $resource),
            route('admin.bingos.index'),
            route('admin.bingos.edit', $bingo),
            route('admin.housekeeping'),
            route('admin.housekeeping.bingos'),
            route('admin.pages.edit', 'home'),
            route('admin.word-lists.index'),
            route('admin.games.index'),
            route('admin.games.create'),
            route('admin.games.night', '2026-01-01'),
            route('admin.games.ratings', '2026-01-01'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $this->delete(route('admin.players.destroy', $player))->assertRedirect(route('login'));
        $this->assertModelExists($player);
    }

    public function test_admins_see_the_administration_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.players.index'))
            ->assertOk()
            ->assertSee('Administration')
            ->assertSee(route('admin.resource-groups.index'), false);
    }
}
