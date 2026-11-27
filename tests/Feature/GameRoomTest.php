<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameRoomTest extends TestCase
{
    use RefreshDatabase;

    private function player(): User
    {
        return User::factory()->create();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::SuperAdmin])->save();

        return $admin;
    }

    private function settings(array $override = []): array
    {
        return array_merge([
            'level' => 10,
            'operations' => ['multiplication', 'addition'],
            'wrong_answer_penalty' => false,
        ], $override);
    }

    /** @return array{0: User, 1: string} */
    private function hostWithRoom(): array
    {
        $host = $this->player();
        $code = $this->actingAs($host)->postJson('/api/game/rooms', $this->settings())
            ->assertCreated()
            ->json('data.code');

        return [$host, $code];
    }

    /** @return array{0: User, 1: User, 2: string} */
    private function pairedRoom(): array
    {
        [$host, $code] = $this->hostWithRoom();
        $guest = $this->player();

        $this->actingAs($guest)->postJson('/api/game/rooms/join', ['code' => $code])->assertOk();

        return [$host, $guest, $code];
    }

    public function test_user_can_create_room(): void
    {
        $host = $this->player();

        $this->actingAs($host)->postJson('/api/game/rooms', $this->settings(['level' => 20]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.is_host', true)
            ->assertJsonPath('data.my_side', 'left')
            ->assertJsonPath('data.settings.level', 20)
            ->assertJsonCount(1, 'data.players');

        $this->assertDatabaseHas('game_rooms', ['host_id' => $host->id, 'level' => 20]);
        $this->assertSame(20, $host->gameStatistic->refresh()->last_settings['level']);
    }

    public function test_settings_are_validated(): void
    {
        $this->actingAs($this->player());

        $this->postJson('/api/game/rooms', $this->settings(['level' => 3]))->assertUnprocessable()->assertJsonValidationErrors(['level']);
        $this->postJson('/api/game/rooms', $this->settings(['level' => 101]))->assertUnprocessable()->assertJsonValidationErrors(['level']);
        $this->postJson('/api/game/rooms', $this->settings(['operations' => []]))->assertUnprocessable()->assertJsonValidationErrors(['operations']);
        $this->postJson('/api/game/rooms', $this->settings(['operations' => ['power']]))->assertUnprocessable()->assertJsonValidationErrors(['operations.0']);
        $this->postJson('/api/game/rooms', $this->settings(['operations' => ['addition', 'addition']]))->assertUnprocessable();
    }

    public function test_room_codes_are_unique(): void
    {
        $codes = [];

        for ($i = 0; $i < 5; $i++) {
            $codes[] = $this->actingAs($this->player())->postJson('/api/game/rooms', $this->settings())->json('data.code');
        }

        $this->assertCount(5, array_unique($codes));
        $this->assertMatchesRegularExpression('/^[A-Z2-9]{6}$/', $codes[0]);
    }

    public function test_user_cannot_have_two_active_rooms(): void
    {
        [$host, $code] = $this->hostWithRoom();

        $this->actingAs($host)->postJson('/api/game/rooms', $this->settings())
            ->assertStatus(409)
            ->assertJsonPath('code', 'already_in_room')
            ->assertJsonPath('room_code', $code);
    }

    public function test_guest_can_lookup_and_join_room(): void
    {
        [, $code] = $this->hostWithRoom();
        $guest = $this->player();

        $this->actingAs($guest)->postJson('/api/game/rooms/lookup', ['code' => strtolower($code)])
            ->assertOk()
            ->assertJsonPath('data.joinable', true)
            ->assertJsonPath('data.players_count', 1);

        $this->postJson('/api/game/rooms/join', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.my_side', 'right')
            ->assertJsonPath('data.is_host', false)
            ->assertJsonCount(2, 'data.players');
    }

    public function test_room_holds_at_most_two_players(): void
    {
        [, , $code] = $this->pairedRoom();

        $this->actingAs($this->player())->postJson('/api/game/rooms/join', ['code' => $code])
            ->assertStatus(409)
            ->assertJsonPath('code', 'room_full');

        $this->postJson('/api/game/rooms/lookup', ['code' => $code])->assertJsonPath('data.joinable', false);
    }

    public function test_host_joining_own_room_does_not_duplicate(): void
    {
        [$host, $code] = $this->hostWithRoom();

        $this->actingAs($host)->postJson('/api/game/rooms/join', ['code' => $code])
            ->assertOk()
            ->assertJsonCount(1, 'data.players');
    }

    public function test_unknown_code_returns_not_found(): void
    {
        $this->actingAs($this->player());

        $this->postJson('/api/game/rooms/lookup', ['code' => 'ZZZZZZ'])->assertNotFound()->assertJsonPath('code', 'room_not_found');
        $this->postJson('/api/game/rooms/join', ['code' => 'ZZZZZZ'])->assertNotFound();
        $this->postJson('/api/game/rooms/join', ['code' => 'abc'])->assertUnprocessable()->assertJsonValidationErrors(['code']);
    }

    public function test_ready_flow_updates_room_status(): void
    {
        [$host, $guest, $code] = $this->pairedRoom();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting');

        $this->actingAs($guest)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])
            ->assertOk()
            ->assertJsonPath('data.status', 'ready');

        $this->postJson("/api/game/rooms/{$code}/ready", ['ready' => false])
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting');
    }

    public function test_cannot_get_ready_without_opponent(): void
    {
        [$host, $code] = $this->hostWithRoom();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])
            ->assertStatus(409)
            ->assertJsonPath('code', 'waiting_opponent');
    }

    public function test_guest_leaving_reopens_room_and_resets_ready(): void
    {
        [$host, $guest, $code] = $this->pairedRoom();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true]);
        $this->actingAs($guest)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true]);

        $this->postJson("/api/game/rooms/{$code}/leave")->assertOk();

        $this->actingAs($host)->getJson("/api/game/rooms/{$code}")
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.players.0.is_ready', false)
            ->assertJsonCount(1, 'data.players');

        $this->actingAs($guest)->postJson('/api/game/rooms', $this->settings())->assertCreated();
    }

    public function test_host_can_cancel_room_and_guest_is_freed(): void
    {
        [$host, $guest, $code] = $this->pairedRoom();

        $this->actingAs($host)->deleteJson("/api/game/rooms/{$code}")->assertOk();

        $this->actingAs($guest)->getJson("/api/game/rooms/{$code}")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->postJson('/api/game/rooms/lookup', ['code' => $code])->assertJsonPath('data.joinable', false);
        $this->postJson('/api/game/rooms', $this->settings())->assertCreated();
    }

    public function test_host_leaving_cancels_room(): void
    {
        [$host, $code] = $this->hostWithRoom();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/leave")->assertOk();

        $this->assertDatabaseHas('game_rooms', ['code' => $code, 'status' => 'cancelled']);
    }

    public function test_cancelled_room_cannot_be_joined(): void
    {
        [$host, $code] = $this->hostWithRoom();
        $this->actingAs($host)->deleteJson("/api/game/rooms/{$code}")->assertOk();

        $this->actingAs($this->player())->postJson('/api/game/rooms/join', ['code' => $code])
            ->assertStatus(409)
            ->assertJsonPath('code', 'room_closed');
    }

    public function test_only_host_can_cancel(): void
    {
        [, $guest, $code] = $this->pairedRoom();

        $this->actingAs($guest)->deleteJson("/api/game/rooms/{$code}")->assertForbidden();

        $this->assertDatabaseHas('game_rooms', ['code' => $code, 'status' => 'waiting']);
    }

    public function test_non_member_cannot_view_or_change_room(): void
    {
        [, $code] = $this->hostWithRoom();

        $this->actingAs($this->player());

        $this->getJson("/api/game/rooms/{$code}")->assertForbidden();
        $this->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertForbidden();
        $this->postJson("/api/game/rooms/{$code}/leave")->assertForbidden();
    }

    public function test_super_admin_cannot_use_game_endpoints(): void
    {
        $this->actingAs($this->admin());

        $this->postJson('/api/game/rooms', $this->settings())->assertForbidden();
        $this->getJson('/api/game/overview')->assertForbidden();
    }

    public function test_deactivated_user_cannot_create_room(): void
    {
        $user = $this->player();
        $user->forceFill(['is_active' => false])->save();

        $this->actingAs($user)->postJson('/api/game/rooms', $this->settings())
            ->assertForbidden()
            ->assertJsonPath('code', 'account_deactivated');
    }
}
