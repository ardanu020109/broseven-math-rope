<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_are_sent(): void
    {
        $this->getJson('/api/public/site')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_hsts_is_sent_only_over_https(): void
    {
        config(['broseven.security.hsts' => true]);

        $this->getJson('/api/public/site')->assertHeaderMissing('Strict-Transport-Security');
        $this->getJson('https://localhost/api/public/site')->assertHeader('Strict-Transport-Security');
    }

    public function test_csp_modes(): void
    {
        config(['broseven.security.csp' => 'enforce']);
        $enforced = $this->getJson('/api/public/site')
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');

        $policy = $enforced->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $policy);
        $this->assertStringContainsString("script-src 'self'", $policy);

        config(['broseven.security.csp' => 'report']);
        $this->getJson('/api/public/site')
            ->assertHeader('Content-Security-Policy-Report-Only')
            ->assertHeaderMissing('Content-Security-Policy');

        config(['broseven.security.csp' => 'off']);
        $this->getJson('/api/public/site')
            ->assertHeaderMissing('Content-Security-Policy')
            ->assertHeaderMissing('Content-Security-Policy-Report-Only');
    }

    public function test_login_is_rate_limited_after_five_failures(): void
    {
        User::factory()->create(['email' => 'korban@example.test']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['login' => 'korban@example.test', 'password' => 'salah'])
                ->assertUnprocessable();
        }

        // Bahkan password benar ditolak selama pembatasan aktif.
        $this->postJson('/api/login', ['login' => 'korban@example.test', 'password' => 'password'])
            ->assertStatus(429);

        $this->assertGuest();
    }

    public function test_register_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/register', [])->assertUnprocessable();
        }

        $this->postJson('/api/register', [])->assertStatus(429);
    }

    public function test_error_responses_do_not_leak_internals_when_debug_is_off(): void
    {
        config(['app.debug' => false]);

        $this->getJson('/api/route-yang-tidak-ada')
            ->assertNotFound()
            ->assertJsonMissingPath('trace')
            ->assertJsonMissingPath('exception')
            ->assertJsonMissingPath('file');
    }
}