<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_an_administrator(): void
    {
        $this->artisanCommand('app:create-admin', ['email' => 'new@example.com', '--name' => 'New Admin', '--password' => 'a-long-password'])
            ->assertSuccessful();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $this->assertSame('New Admin', $user->name);
        $this->assertTrue(Hash::check('a-long-password', $user->password));
    }

    public function test_it_resets_the_password_of_an_existing_administrator(): void
    {
        $user = User::factory()->create();

        $this->artisanCommand('app:create-admin', ['email' => $user->email, '--password' => 'a-long-password'])->assertSuccessful();

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('a-long-password', $user->fresh()->password));
    }

    public function test_it_refuses_a_weak_password(): void
    {
        $this->artisanCommand('app:create-admin', ['email' => 'new@example.com', '--name' => 'X', '--password' => 'short'])->assertFailed();

        $this->assertSame(0, User::count());
    }
}
