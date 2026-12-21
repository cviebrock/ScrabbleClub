<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlashMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_flash_messages_are_shown_above_the_page_content(): void
    {
        $this->withSession(['success' => 'Saved it.', 'error' => 'Could not do that.'])
            ->get(route('home'))
            ->assertSee('Saved it.')
            ->assertSee('Could not do that.');
    }
}
