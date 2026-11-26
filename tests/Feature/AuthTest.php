<?php

namespace Tests\Feature;

use App\Enums\UserRole;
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

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Budi Santoso',
            'username' => 'budi_rope',
            'email' => 'budi@example.test',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ], $override);
    }

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'username' => 'pemain_'.fake()->unique()->numerify('###'),
        ], $attributes));
    }

    private function makeAdmin(): User
    {
        $admin = $this->makeUser();
        $admin->forceFill(['role' => UserRole::SuperAdmin])->save();

        return $admin;
    }

    public function test_user_can_register(): void
    {
        $this->postJson('/api/register', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.role', 'user')
            ->assertJsonPath('data.email', 'budi@example.test')
            ->assertJsonMissingPath('data.password');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'budi@example.test', 'role' => 'user', 'is_active' => true]);
        $this->assertDatabaseHas('user_game_statistics', ['total_matches' => 0]);
    }

    public function test_register_cannot_choose_super_admin_role(): void
    {
        $this->postJson('/api/register', $this->payload(['role' => 'super_admin', 'is_active' => false]))
            ->assertCreated()
            ->assertJsonPath('data.role', 'user');

        $this->assertDatabaseHas('users', ['email' => 'budi@example.test', 'role' => 'user', 'is_active' => true]);
    }

    public function test_register_validates_input(): void
    {
        $this->makeUser(['email' => 'budi@example.test']);

        $this->postJson('/api/register', $this->payload(['password' => 'pendek', 'password_confirmation' => 'beda']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_user_can_login_with_email_or_username(): void
    {
        $user = $this->makeUser(['email' => 'andi@example.test', 'username' => 'andi_rope']);

        $this->postJson('/api/login', ['login' => 'andi@example.test', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->postJson('/api/logout')->assertOk();

        $this->postJson('/api/login', ['login' => 'ANDI_rope', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->makeUser(['email' => 'andi@example.test']);

        $this->postJson('/api/login', ['login' => 'andi@example.test', 'password' => 'salah'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['login']);

        $this->assertGuest();
    }

    public function test_inactive_account_cannot_login(): void
    {
        $user = $this->makeUser(['email' => 'nonaktif@example.test']);
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('/api/login', ['login' => 'nonaktif@example.test', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'account_deactivated');

        $this->assertGuest();
    }

    public function test_logged_in_user_is_blocked_after_deactivation(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->getJson('/api/user')->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('code', 'account_deactivated');
    }

    public function test_guest_cannot_access_protected_endpoints(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
        $this->getJson('/api/admin/ping')->assertUnauthorized();
    }

    public function test_regular_user_cannot_access_admin_endpoints(): void
    {
        $this->actingAs($this->makeUser())
            ->getJson('/api/admin/ping')
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden_role');
    }

    public function test_super_admin_can_access_admin_endpoints(): void
    {
        $this->actingAs($this->makeAdmin())
            ->getJson('/api/admin/ping')
            ->assertOk()
            ->assertJsonPath('message', 'pong');
    }

    public function test_user_can_logout(): void
    {
        $this->actingAs($this->makeUser())
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertGuest();
    }

    public function test_forgot_password_sends_reset_notification(): void
    {
        Notification::fake();

        $user = $this->makeUser(['email' => 'lupa@example.test']);

        $this->postJson('/api/forgot-password', ['email' => 'lupa@example.test'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_forgot_password_does_not_reveal_unknown_email(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => 'tidakada@example.test'])->assertOk();

        Notification::assertNothingSent();
    }

    public function test_user_can_reset_password_with_valid_token(): void
    {
        $user = $this->makeUser(['email' => 'reset@example.test']);
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'reset@example.test',
            'password' => 'PasswordBaru1',
            'password_confirmation' => 'PasswordBaru1',
        ])->assertOk();

        $this->assertTrue(Hash::check('PasswordBaru1', $user->refresh()->password));
    }

    public function test_reset_password_rejects_invalid_token(): void
    {
        $this->makeUser(['email' => 'reset@example.test']);

        $this->postJson('/api/reset-password', [
            'token' => 'token-palsu',
            'email' => 'reset@example.test',
            'password' => 'PasswordBaru1',
            'password_confirmation' => 'PasswordBaru1',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }
}