<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\PlayerSide;
use App\Enums\RoomStatus;
use App\Enums\UserRole;
use App\Models\GameRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function player(array $attributes = [], bool $active = true): User
    {
        $user = User::factory()->create($attributes);

        if (! $active) {
            $user->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();
        }

        return $user;
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::SuperAdmin])->save();

        return $admin;
    }

    private function makeRoom(User $host, RoomStatus $status): GameRoom
    {
        return GameRoom::create([
            'code' => strtoupper(substr(md5(uniqid('', true)), 0, 6)),
            'host_id' => $host->id,
            'status' => $status,
            'level' => 10,
            'operations' => ['addition'],
        ]);
    }

    /* ----- Akses ----- */

    public function test_regular_user_cannot_access_admin_endpoints(): void
    {
        $this->actingAs($this->player());

        $this->getJson('/api/admin/dashboard')->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();
    }

    public function test_guest_cannot_access_admin_endpoints(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }

    /* ----- Dashboard & daftar pengguna ----- */

    public function test_dashboard_counts_players_only(): void
    {
        $this->player();
        $this->player();
        $this->player([], false);

        $this->actingAs($this->admin())
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.users.total', 3)
            ->assertJsonPath('data.users.active', 2)
            ->assertJsonPath('data.users.inactive', 1)
            ->assertJsonCount(7, 'data.activity');
    }

    public function test_admin_can_search_and_filter_users(): void
    {
        $this->player(['name' => 'Budi Santoso']);
        $this->player(['name' => 'Citra Lestari']);
        $this->player(['name' => 'Dewi Anggraini'], false);

        $this->actingAs($this->admin());

        $this->getJson('/api/admin/users?search=budi')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Budi Santoso');

        $this->getJson('/api/admin/users?status=inactive')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Dewi Anggraini');

        $this->getJson('/api/admin/users?registered_from=2999-01-01')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->getJson('/api/admin/users?status=ngawur')->assertUnprocessable();
    }

    public function test_admin_can_view_user_detail(): void
    {
        $user = $this->player(['name' => 'Eko Prasetyo']);

        $this->actingAs($this->admin())
            ->getJson("/api/admin/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Eko Prasetyo')
            ->assertJsonMissingPath('data.password');
    }

    /* ----- Status akun ----- */

    public function test_admin_can_deactivate_and_reactivate_user(): void
    {
        $user = $this->player(['email' => 'target@example.test']);

        $this->actingAs($this->admin())
            ->patchJson("/api/admin/users/{$user->id}/status", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($user->refresh()->is_active);
        $this->assertNotNull($user->deactivated_at);

        $this->postJson('/api/login', ['login' => 'target@example.test', 'password' => 'password'])
            ->assertForbidden()
            ->assertJsonPath('code', 'account_deactivated');

        $this->patchJson("/api/admin/users/{$user->id}/status", ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertTrue($user->refresh()->is_active);
        $this->assertNull($user->deactivated_at);
    }

    public function test_admin_cannot_deactivate_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patchJson("/api/admin/users/{$admin->id}/status", ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_admin_cannot_deactivate_another_super_admin(): void
    {
        $other = $this->admin();

        $this->actingAs($this->admin())
            ->patchJson("/api/admin/users/{$other->id}/status", ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($other->refresh()->is_active);
    }

    public function test_regular_user_cannot_change_status(): void
    {
        $target = $this->player();

        $this->actingAs($this->player())
            ->patchJson("/api/admin/users/{$target->id}/status", ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($target->refresh()->is_active);
    }

    /* ----- Dampak ke room dan pertandingan ----- */

    public function test_deactivating_host_cancels_waiting_room(): void
    {
        $host = $this->player();
        $room = $this->makeRoom($host, RoomStatus::Waiting);
        $room->players()->create(['user_id' => $host->id, 'side' => PlayerSide::Left]);

        $this->actingAs($this->admin())
            ->patchJson("/api/admin/users/{$host->id}/status", ['is_active' => false])
            ->assertOk();

        $room->refresh();

        $this->assertSame(RoomStatus::Cancelled, $room->status);
        $this->assertNotNull($room->cancelled_at);
    }

    public function test_deactivating_guest_player_reopens_room(): void
    {
        $host = $this->player();
        $guest = $this->player();

        $room = $this->makeRoom($host, RoomStatus::Ready);
        $room->players()->create(['user_id' => $host->id, 'side' => PlayerSide::Left, 'is_ready' => true]);
        $room->players()->create(['user_id' => $guest->id, 'side' => PlayerSide::Right, 'is_ready' => true]);

        $this->actingAs($this->admin())
            ->patchJson("/api/admin/users/{$guest->id}/status", ['is_active' => false])
            ->assertOk();

        $this->assertSame(RoomStatus::Waiting, $room->refresh()->status);
        $this->assertSame(1, $room->players()->count());
        $this->assertFalse((bool) $room->players()->first()->is_ready);
    }

    public function test_deactivating_player_in_match_abandons_it(): void
    {
        $a = $this->player();
        $b = $this->player();

        $room = $this->makeRoom($a, RoomStatus::Playing);
        $room->players()->create(['user_id' => $a->id, 'side' => PlayerSide::Left]);
        $room->players()->create(['user_id' => $b->id, 'side' => PlayerSide::Right]);

        $match = $room->matches()->create([
            'status' => MatchStatus::Playing,
            'level' => 10,
            'operations' => ['addition'],
            'started_at' => now()->subSeconds(30),
        ]);
        $match->players()->create(['user_id' => $a->id, 'side' => PlayerSide::Left]);
        $match->players()->create(['user_id' => $b->id, 'side' => PlayerSide::Right]);

        $this->actingAs($this->admin())
            ->patchJson("/api/admin/users/{$a->id}/status", ['is_active' => false])
            ->assertOk();

        $match->refresh();

        $this->assertSame(MatchStatus::Abandoned, $match->status);
        $this->assertSame($b->id, $match->winner_id);
        $this->assertSame(PlayerSide::Right, $match->winner_side);
        $this->assertSame(RoomStatus::Finished, $room->refresh()->status);
        $this->assertTrue((bool) $match->players()->where('user_id', $a->id)->first()->left_early);
        $this->assertTrue((bool) $match->players()->where('user_id', $b->id)->first()->is_winner);
    }
}