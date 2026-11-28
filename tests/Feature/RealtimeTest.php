<?php

namespace Tests\Feature;

use App\Events\AnswerResult;
use App\Events\AnswerSubmitted;
use App\Events\GameCountdownStarted;
use App\Events\GameFinished;
use App\Events\GameStarted;
use App\Events\PlayerDisconnected;
use App\Events\PlayerJoinedRoom;
use App\Events\PlayerReady;
use App\Events\PlayerReconnected;
use App\Events\QuestionGenerated;
use App\Events\RoomUpdated;
use App\Events\RopePositionUpdated;
use App\Models\GameMatch;
use App\Models\GameQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class RealtimeTest extends TestCase
{
    use RefreshDatabase;

    private const EVENTS = [
        PlayerJoinedRoom::class, PlayerReady::class, RoomUpdated::class, GameCountdownStarted::class,
        GameStarted::class, QuestionGenerated::class, AnswerSubmitted::class, AnswerResult::class,
        RopePositionUpdated::class, PlayerDisconnected::class, PlayerReconnected::class, GameFinished::class,
    ];

    /** @return array{0: User, 1: User, 2: string} */
    private function pair(): array
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();

        $code = $this->actingAs($host)->postJson('/api/game/rooms', [
            'level' => 10,
            'operations' => ['addition'],
        ])->assertCreated()->json('data.code');

        $this->actingAs($guest)->postJson('/api/game/rooms/join', ['code' => $code])->assertOk();

        return [$host, $guest, $code];
    }

    /** @return array{0: User, 1: User, 2: string} */
    private function startMatch(): array
    {
        [$host, $guest, $code] = $this->pair();

        $this->actingAs($guest)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertOk();
        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertOk();
        $this->postJson("/api/game/rooms/{$code}/start")->assertOk();

        $match = GameMatch::query()->latest('id')->firstOrFail();
        $this->travelTo($match->countdown_ends_at->copy()->addSecond());
        $this->getJson("/api/game/rooms/{$code}/match")->assertOk();

        return [$host, $guest, $code];
    }

    private function sent(string $class): Collection
    {
        return Event::dispatched($class)->map(fn (array $args) => $args[0]);
    }

    private function heartbeat(User $user, string $code)
    {
        return $this->actingAs($user)->postJson("/api/game/rooms/{$code}/heartbeat");
    }

    private function useReverbAuth(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-key',
            'broadcasting.connections.reverb.secret' => 'test-secret',
            'broadcasting.connections.reverb.app_id' => 'test-app',
        ]);

        Broadcast::purge('reverb');
        require base_path('routes/channels.php');
    }

    /* ----- Event room ----- */

    public function test_room_events_use_the_presence_channel_of_the_room(): void
    {
        Event::fake(self::EVENTS);

        [$host, $guest, $code] = $this->pair();

        Event::assertDispatched(PlayerJoinedRoom::class, fn ($e) => $e->roomCode === $code
            && $e->data['player']['user_id'] === $guest->id
            && $e->broadcastOn()[0]->name === 'presence-room.'.$code
            && $e->broadcastAs() === 'PlayerJoinedRoom');

        $this->actingAs($guest)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertOk();
        Event::assertDispatched(PlayerReady::class, fn ($e) => $e->data['user_id'] === $guest->id && $e->data['is_ready'] === true);

        $this->postJson("/api/game/rooms/{$code}/leave")->assertOk();
        Event::assertDispatched(RoomUpdated::class, fn ($e) => $e->data['reason'] === 'left');
    }

    public function test_match_lifecycle_dispatches_all_game_events(): void
    {
        Event::fake(self::EVENTS);

        [$host, , $code] = $this->startMatch();

        Event::assertDispatched(GameCountdownStarted::class);
        Event::assertDispatched(GameStarted::class, fn ($e) => $e->data['question_time_limit'] === 15);
        Event::assertDispatched(QuestionGenerated::class, fn ($e) => $e->data['number'] === 1 && $e->data['owner_id'] === 0);

        $question = GameQuestion::query()->latest('id')->firstOrFail();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/answer", [
            'question_id' => $question->id,
            'answer' => $question->correct_answer,
        ])->assertOk();

        Event::assertDispatched(AnswerSubmitted::class, fn ($e) => $e->data['user_id'] === $host->id && $e->data['question_number'] === 1);
        Event::assertDispatched(AnswerResult::class, fn ($e) => $e->data['is_correct'] === true && $e->data['pull'] === 2);
        Event::assertDispatched(RopePositionUpdated::class, fn ($e) => $e->data['rope_position'] === -2);
        Event::assertDispatched(QuestionGenerated::class, fn ($e) => $e->data['number'] === 2);
    }

    public function test_finishing_dispatches_game_finished(): void
    {
        Event::fake(self::EVENTS);

        [$host, , $code] = $this->startMatch();
        GameMatch::query()->update(['rope_position' => -9]);

        $question = GameQuestion::query()->latest('id')->firstOrFail();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/answer", [
            'question_id' => $question->id,
            'answer' => $question->correct_answer,
        ])->assertOk();

        Event::assertDispatched(GameFinished::class, fn ($e) => $e->data['winner_user_id'] === $host->id
            && $e->data['finish_reason'] === 'rope'
            && $e->data['winner_side'] === 'left');
    }

    public function test_event_payloads_never_contain_answers_or_question_text(): void
    {
        Event::fake(self::EVENTS);

        [$host, , $code] = $this->startMatch();
        $question = GameQuestion::query()->latest('id')->firstOrFail();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/answer", [
            'question_id' => $question->id,
            'answer' => $question->correct_answer,
        ])->assertOk();

        $checked = 0;

        foreach (self::EVENTS as $class) {
            foreach ($this->sent($class) as $event) {
                $json = json_encode($event->broadcastWith(), JSON_UNESCAPED_UNICODE);

                $this->assertStringNotContainsString('"correct_answer"', $json);
                $this->assertDoesNotMatchRegularExpression('/\d+ [×+−÷] \d+/u', $json);
                $checked++;
            }
        }

        $this->assertGreaterThan(5, $checked);
    }

    /* ----- Otorisasi channel ----- */

    public function test_only_room_members_can_authorize_the_room_channel(): void
    {
        [$host, $guest, $code] = $this->pair();
        $outsider = User::factory()->create();

        $this->useReverbAuth();
        $payload = ['channel_name' => 'presence-room.'.$code, 'socket_id' => '1234.5678'];

        $this->actingAs($host)->postJson('/broadcasting/auth', $payload)
            ->assertOk()
            ->assertJsonStructure(['auth', 'channel_data']);

        $this->actingAs($guest)->postJson('/broadcasting/auth', $payload)->assertOk();
        $this->actingAs($outsider)->postJson('/broadcasting/auth', $payload)->assertForbidden();

        $host->forceFill(['is_active' => false])->save();
        $this->actingAs($host)->postJson('/broadcasting/auth', $payload)->assertForbidden();
    }

    public function test_guest_cannot_authorize_the_room_channel(): void
    {
        $this->useReverbAuth();

        $this->postJson('/broadcasting/auth', ['channel_name' => 'presence-room.ABC234', 'socket_id' => '1234.5678'])
            ->assertForbidden();
    }

    public function test_csrf_token_endpoint_requires_login(): void
    {
        $this->getJson('/api/csrf-token')->assertUnauthorized();

        $this->actingAs(User::factory()->create())->getJson('/api/csrf-token')
            ->assertOk()
            ->assertJsonStructure(['token']);
    }

    /* ----- Disconnect dan reconnect ----- */

    public function test_heartbeat_requires_membership(): void
    {
        [, , $code] = $this->pair();

        $this->heartbeat(User::factory()->create(), $code)->assertForbidden();
    }

    public function test_stale_opponent_is_flagged_then_reconnects(): void
    {
        Event::fake(self::EVENTS);

        [$host, $guest, $code] = $this->pair();
        $this->travelTo(now()->addSeconds(12));

        $this->heartbeat($host, $code)
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonPath('data.players.1.is_connected', false);

        Event::assertDispatched(PlayerDisconnected::class, fn ($e) => $e->data['user_id'] === $guest->id);

        $this->heartbeat($guest, $code)->assertOk()->assertJsonPath('data.players.1.is_connected', true);

        Event::assertDispatched(PlayerReconnected::class, fn ($e) => $e->data['user_id'] === $guest->id);
    }

    public function test_idle_guest_is_removed_from_waiting_room(): void
    {
        Event::fake(self::EVENTS);

        [$host, , $code] = $this->pair();
        $this->travelTo(now()->addSeconds(61));

        $this->heartbeat($host, $code)
            ->assertOk()
            ->assertJsonPath('data.status', 'waiting')
            ->assertJsonCount(1, 'data.players');

        Event::assertDispatched(RoomUpdated::class, fn ($e) => $e->data['reason'] === 'timeout');
    }

    public function test_idle_host_cancels_waiting_room(): void
    {
        [, $guest, $code] = $this->pair();
        $this->travelTo(now()->addSeconds(61));

        $this->heartbeat($guest, $code)->assertOk()->assertJsonPath('data.status', 'cancelled');
    }

    public function test_stale_player_forfeits_a_running_match(): void
    {
        Event::fake(self::EVENTS);

        [$host, , $code] = $this->startMatch();
        $this->travelTo(now()->addSeconds(31));

        $this->heartbeat($host, $code)->assertOk()->assertJsonPath('data.status', 'finished');

        $this->assertDatabaseHas('game_matches', ['status' => 'abandoned', 'winner_id' => $host->id]);
        Event::assertDispatched(GameFinished::class, fn ($e) => $e->data['finish_reason'] === 'forfeit'
            && $e->data['winner_user_id'] === $host->id);
    }
}
