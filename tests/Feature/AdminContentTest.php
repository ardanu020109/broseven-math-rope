<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Faq;
use App\Models\User;
use App\Models\WebsiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::SuperAdmin])->save();

        return $admin;
    }

    private function settingsPayload(array $override = []): array
    {
        return array_merge([
            'site_name' => 'Math Rope Baru',
            'site_tagline' => 'Tagline baru',
            'site_description' => 'Deskripsi baru',
            'contact_email' => 'halo@example.test',
            'hero_title' => 'Judul Hero Baru',
            'hero_subtitle' => 'Subjudul baru',
            'hero_button_text' => 'Main Sekarang',
            'hero_button_url' => '/register',
            'about_title' => 'Tentang Baru',
            'about_description' => 'Deskripsi tentang',
            'about_extra' => '',
            'operations_title' => 'Operasi',
            'operations_description' => 'Deskripsi operasi',
            'how_title' => 'Cara Main',
            'how_description' => 'Deskripsi cara main',
            'how_steps' => [
                ['title' => 'Langkah satu', 'description' => 'Deskripsi satu'],
                ['title' => 'Langkah dua', 'description' => ''],
            ],
            'appearance_show_floating_symbols' => false,
            'appearance_show_hero_preview' => true,
            'appearance_hero_style' => 'aurora',
            'appearance_section_tone' => 'cyan',
        ], $override);
    }

    /* ----- Endpoint publik ----- */

    public function test_public_site_returns_defaults_without_seeding(): void
    {
        $this->getJson('/api/public/site')
            ->assertOk()
            ->assertJsonPath('data.settings.site_name', 'BroSeven! Math Rope')
            ->assertJsonCount(6, 'data.settings.how_steps')
            ->assertJsonPath('data.faqs', []);
    }

    public function test_public_site_lists_only_active_faqs_in_order(): void
    {
        Faq::create(['question' => 'B', 'answer' => 'b', 'sort_order' => 2, 'is_active' => true]);
        Faq::create(['question' => 'A', 'answer' => 'a', 'sort_order' => 1, 'is_active' => true]);
        Faq::create(['question' => 'Hidden', 'answer' => 'h', 'sort_order' => 3, 'is_active' => false]);

        $response = $this->getJson('/api/public/site')
            ->assertOk()
            ->assertJsonCount(2, 'data.faqs');

        $this->assertSame('A', $response->json('data.faqs.0.question'));
    }

    /* ----- Pengaturan website ----- */

    public function test_admin_can_update_website_settings(): void
    {
        $this->actingAs($this->admin())
            ->putJson('/api/admin/website-settings', $this->settingsPayload())
            ->assertOk()
            ->assertJsonPath('data.site_name', 'Math Rope Baru');

        $this->getJson('/api/public/site')
            ->assertOk()
            ->assertJsonPath('data.settings.site_name', 'Math Rope Baru')
            ->assertJsonPath('data.settings.hero_title', 'Judul Hero Baru')
            ->assertJsonPath('data.settings.appearance_show_floating_symbols', false)
            ->assertJsonPath('data.settings.appearance_hero_style', 'aurora')
            ->assertJsonCount(2, 'data.settings.how_steps');
    }

    public function test_regular_user_cannot_update_website_settings(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/api/admin/website-settings', $this->settingsPayload())
            ->assertForbidden();

        $this->assertDatabaseMissing('website_settings', ['key' => 'site_name']);
    }

    public function test_settings_reject_unsafe_button_urls(): void
    {
        $this->actingAs($this->admin());

        $this->putJson('/api/admin/website-settings', $this->settingsPayload(['hero_button_url' => 'javascript:alert(1)']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hero_button_url']);

        $this->putJson('/api/admin/website-settings', $this->settingsPayload(['hero_button_url' => '//evil.test/x']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hero_button_url']);

        $this->putJson('/api/admin/website-settings', $this->settingsPayload(['hero_button_url' => 'https://example.test/main']))
            ->assertOk();
    }

    public function test_settings_require_at_least_one_how_step(): void
    {
        $this->actingAs($this->admin())
            ->putJson('/api/admin/website-settings', $this->settingsPayload(['how_steps' => []]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['how_steps']);
    }

    public function test_admin_can_upload_and_remove_logo(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin());

        $response = $this->postJson('/api/admin/website-settings/images/logo_path', [
            'image' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertOk();

        $this->assertNotNull($response->json('data.logo_url'));

        $path = WebsiteSetting::query()->where('key', 'logo_path')->value('value');
        Storage::disk('public')->assertExists($path);

        $this->deleteJson('/api/admin/website-settings/images/logo_path')
            ->assertOk()
            ->assertJsonPath('data.logo_url', null);

        Storage::disk('public')->assertMissing($path);
    }

    public function test_image_upload_rejects_non_images_and_unknown_keys(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin());

        $this->postJson('/api/admin/website-settings/images/logo_path', [
            'image' => UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors(['image']);

        $this->postJson('/api/admin/website-settings/images/password', [
            'image' => UploadedFile::fake()->image('a.png', 50, 50),
        ])->assertNotFound();
    }

    /* ----- FAQ ----- */

    public function test_admin_can_manage_faqs(): void
    {
        $this->actingAs($this->admin());

        $first = $this->postJson('/api/admin/faqs', ['question' => 'Q1', 'answer' => 'A1'])
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 1)
            ->assertJsonPath('data.is_active', true)
            ->json('data.id');

        $second = $this->postJson('/api/admin/faqs', ['question' => 'Q2', 'answer' => 'A2'])
            ->assertCreated()
            ->assertJsonPath('data.sort_order', 2)
            ->json('data.id');

        $this->putJson("/api/admin/faqs/{$first}", ['question' => 'Q1 baru', 'answer' => 'A1', 'is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.question', 'Q1 baru')
            ->assertJsonPath('data.is_active', false);

        $this->putJson('/api/admin/faqs/reorder', ['ids' => [$second, $first]])->assertOk();

        $list = $this->getJson('/api/admin/faqs')->assertOk();
        $this->assertSame([$second, $first], collect($list->json('data'))->pluck('id')->all());

        $this->deleteJson("/api/admin/faqs/{$first}")->assertOk();
        $this->assertDatabaseMissing('faqs', ['id' => $first]);
    }

    public function test_faq_validation(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/api/admin/faqs', ['question' => '', 'answer' => 'A'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['question']);

        $this->putJson('/api/admin/faqs/reorder', ['ids' => [999999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['ids.0']);
    }

    public function test_regular_user_cannot_manage_faqs(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/admin/faqs', ['question' => 'Q', 'answer' => 'A'])->assertForbidden();
        $this->getJson('/api/admin/faqs')->assertForbidden();
    }
}