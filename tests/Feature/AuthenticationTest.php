<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_super_admin_can_log_in(): void
    {
        $admin = $this->superAdmin(['email' => 'root@test.edu']);

        $this->post('/login', ['email' => 'root@test.edu', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['action' => 'auth.login', 'user_id' => $admin->id]);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Total leaflets');
    }

    public function test_staff_can_log_in_and_reach_dashboard(): void
    {
        $staff = $this->staff(['email' => 'officer@test.edu']);

        $this->post('/login', ['email' => 'officer@test.edu', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($staff);
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_invalid_password_is_rejected(): void
    {
        $this->staff(['email' => 'officer@test.edu']);

        $this->from('/login')->post('/login', ['email' => 'officer@test.edu', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

        $this->assertGuest();
    }

    public function test_login_requires_email_and_password(): void
    {
        $this->post('/login', [])->assertSessionHasErrors(['email', 'password']);
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        User::factory()->staff()->inactive()->create(['email' => 'gone@test.edu']);

        $this->post('/login', ['email' => 'gone@test.edu', 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_deactivated_user_is_logged_out_on_next_request(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff);
        $staff->forceFill(['is_active' => false])->save();

        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_repeated_failures(): void
    {
        $this->staff(['email' => 'officer@test.edu']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'officer@test.edu', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'officer@test.edu', 'password' => 'password'])
            ->assertStatus(429);
        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs($this->staff())->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_admin(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->get(route('admin.leaflets.index'))->assertRedirect(route('login'));
    }

    public function test_password_reset_link_is_sent_and_password_can_be_reset(): void
    {
        Notification::fake();
        $user = $this->staff(['email' => 'officer@test.edu']);

        $this->post('/forgot-password', ['email' => 'officer@test.edu'])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'officer@test.edu',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertRedirect(route('login'));

        $this->post('/login', ['email' => 'officer@test.edu', 'password' => 'NewSecret123'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_password_reset_does_not_reveal_unknown_emails(): void
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => 'nobody@test.edu'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'If that email belongs'));
        Notification::assertNothingSent();
    }

    public function test_passwords_are_hashed_and_never_logged(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'New Officer', 'email' => 'new@test.edu', 'role' => User::STAFF,
            'password' => 'Secret1234', 'password_confirmation' => 'Secret1234', 'is_active' => 1,
        ])->assertRedirect();

        $user = User::where('email', 'new@test.edu')->firstOrFail();
        $this->assertNotSame('Secret1234', $user->password);
        $this->assertTrue(password_verify('Secret1234', $user->password));
        foreach (ActivityLog::all() as $log) {
            $this->assertStringNotContainsString('Secret1234', json_encode($log->properties));
        }
    }
}
