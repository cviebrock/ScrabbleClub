<?php

namespace Tests\Feature;

use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_standard_pages_without_overwriting_edits(): void
    {
        Page::factory()->home()->create(['title' => 'Edited by an admin']);

        $this->seed(PageSeeder::class);
        $this->seed(PageSeeder::class);

        $this->assertSame(3, Page::count());
        $this->assertSame('Edited by an admin', Page::where('uri', 'home')->value('title'));
        $this->assertStringContainsString('6:15 – 10:00', Page::where('uri', 'about')->value('body'));
    }
}
