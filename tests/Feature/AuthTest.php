<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_administrator_can_log_in_and_out(): void
    {
        $user = User::factory()->create();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);

        $this->get(route('home'))->assertSee('Log out')->assertDontSee('Log in');

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_the_navigation_groups_account_and_log_out_under_the_users_name(): void
    {
        $user = User::factory()->create(['name' => 'Bob Smith']);

        $response = $this->actingAs($user)->get(route('home'))
            ->assertSeeInOrder(['Bob Smith', 'My Account', 'Log out'])
            ->assertSee(route('account.edit'), false)
            ->assertDontSee('>Account<', false);

        // Once in the desktop menu and once in the mobile menu.
        $this->assertSame(2, substr_count((string) $response->getContent(), 'My Account'));

        $this->post(route('logout'));
        $this->get(route('home'))->assertDontSee('Bob Smith')->assertDontSee('My Account');
    }

    public function test_wrong_credentials_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->from(route('login'))
            ->post(route('login'), ['email' => $user->email, 'password' => 'wrong'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong']);
        }

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_after_logging_in_you_return_to_the_page_you_wanted(): void
    {
        $user = User::factory()->create();

        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('account.edit'));
    }

    public function test_guests_are_sent_to_log_in_and_members_are_not_shown_the_form(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect();
    }

    public function test_admin_dashboard_redirects_to_the_first_admin_section(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.players.index'));
    }

    public function test_password_reset_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): true {
            $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]))->assertOk();

            $this->post(route('password.store'), [
                'token'                 => $notification->token,
                'email'                 => $user->email,
                'password'              => 'a-brand-new-password',
                'password_confirmation' => 'a-brand-new-password',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(Hash::check('a-brand-new-password', $user->fresh()->password));
    }

    public function test_asking_for_a_reset_does_not_reveal_whether_the_address_exists(): void
    {
        Notification::fake();

        $this->post(route('password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('success');

        Notification::assertNothingSent();
    }

    public function test_a_reset_needs_a_valid_token_and_a_strong_password(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post(route('password.store'), ['token' => 'bad', 'email' => $user->email, 'password' => 'a-brand-new-password', 'password_confirmation' => 'a-brand-new-password'])
            ->assertSessionHasErrors('email');
        $this->post(route('password.store'), ['token' => $token, 'email' => $user->email, 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertSessionHasErrors('password');
    }

    public function test_account_details_and_password_can_be_changed(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);

        $this->actingAs($user)->get(route('account.edit'))->assertOk()->assertSee('Old Name');

        $this->actingAs($user)->put(route('account.update'), [
            'name'                  => 'New Name',
            'email'                 => 'new@example.com',
            'current_password'      => 'password',
            'password'              => 'another-long-password',
            'password_confirmation' => 'another-long-password',
        ])->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertSame('New Name', $user->name);
        $this->assertSame('new@example.com', $user->email);
        $this->assertTrue(Hash::check('another-long-password', $user->password));
    }

    public function test_changing_the_password_requires_the_current_one_and_leaving_it_blank_keeps_it(): void
    {
        $user = User::factory()->create();
        $payload = ['name' => $user->name, 'email' => $user->email];

        $this->actingAs($user)->put(route('account.update'), [...$payload, 'current_password' => 'wrong', 'password' => 'another-long-password', 'password_confirmation' => 'another-long-password'])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('account.update'), $payload)->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_the_account_email_must_be_unique(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('account.update'), ['name' => 'X', 'email' => $other->email])
            ->assertSessionHasErrors('email');
    }
}
