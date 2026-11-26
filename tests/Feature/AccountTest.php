<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['username' => 'pemain_satu'], $attributes));
    }

    public function test_user_can_update_profile(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->putJson('/api/account/profile', [
                'name' => 'Nama Baru',
                'username' => 'Nama_Baru',
                'email' => 'baru@example.test',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru')
            ->assertJsonPath('data.username', 'nama_baru');

        $this->assertDatabaseHas('users', ['id' => $user->id, 'email' => 'baru@example.test']);
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->putJson('/api/account/profile', [
                'name' => 'Nama Baru',
                'username' => 'pemain_satu',
                'email' => $user->email,
                'role' => 'super_admin',
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'role' => 'user']);
    }

    public function test_profile_update_rejects_duplicate_email(): void
    {
        $this->makeUser(['username' => 'lain', 'email' => 'dipakai@example.test']);
        $user = $this->makeUser(['username' => 'saya']);

        $this->actingAs($user)
            ->putJson('/api/account/profile', ['name' => 'Saya', 'username' => 'saya', 'email' => 'dipakai@example.test'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_change_password(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)
            ->putJson('/api/account/password', [
                'current_password' => 'password',
                'password' => 'PasswordBaru1',
                'password_confirmation' => 'PasswordBaru1',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('PasswordBaru1', $user->refresh()->password));
    }

    public function test_change_password_requires_correct_current_password(): void
    {
        $this->actingAs($this->makeUser())
            ->putJson('/api/account/password', [
                'current_password' => 'salah',
                'password' => 'PasswordBaru1',
                'password_confirmation' => 'PasswordBaru1',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password']);
    }

    public function test_user_can_upload_and_remove_avatar(): void
    {
        Storage::fake('public');

        $user = $this->makeUser();

        $response = $this->actingAs($user)
            ->postJson('/api/account/avatar', ['avatar' => UploadedFile::fake()->image('foto.jpg', 300, 300)])
            ->assertOk();

        $path = $user->refresh()->avatar_path;

        $this->assertNotNull($path);
        $this->assertNotNull($response->json('data.avatar_url'));
        Storage::disk('public')->assertExists($path);

        $this->deleteJson('/api/account/avatar')->assertOk()->assertJsonPath('data.avatar_url', null);

        Storage::disk('public')->assertMissing($path);
        $this->assertNull($user->refresh()->avatar_path);
    }

    public function test_avatar_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $this->actingAs($this->makeUser())
            ->postJson('/api/account/avatar', ['avatar' => UploadedFile::fake()->create('dokumen.pdf', 50, 'application/pdf')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['avatar']);
    }

    public function test_guest_cannot_change_account(): void
    {
        $this->putJson('/api/account/profile', [])->assertUnauthorized();
        $this->putJson('/api/account/password', [])->assertUnauthorized();
        $this->postJson('/api/account/avatar', [])->assertUnauthorized();
    }
}