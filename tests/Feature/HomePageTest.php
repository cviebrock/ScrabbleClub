<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_renders_inside_the_master_layout(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Hello World');
        $response->assertSee(config('app.name'));
        $response->assertSee('Log in');
        $response->assertSee('Find a Game');
        $response->assertSee('Scrabble Club Portal Software');
        $response->assertSee('SCRABBLE® is a registered trademark of HASBRO, Inc.');
    }
}
