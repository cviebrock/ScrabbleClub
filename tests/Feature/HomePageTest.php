<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_the_home_page_inside_the_master_layout(): void
    {
        Page::factory()->home()->create(['title' => 'Welcome', 'body' => 'We play on **Thursdays**.']);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Welcome');
        $response->assertSee('<strong>Thursdays</strong>', false);
        $response->assertSee('Scrabble Club Portal Software');
        $response->assertSee('SCRABBLE® is a registered trademark of HASBRO, Inc.');
    }

    public function test_home_page_still_renders_before_the_home_page_has_been_created(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(config('scrabble.club_name'));
    }
}
