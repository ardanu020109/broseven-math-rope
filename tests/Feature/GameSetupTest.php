<?php

namespace Tests\Feature;

use App\Enums\PlayerSide;
use App\Models\GameMatch;
use App\Models\GameQuestion;
use App\Models\User;
use App\Services\GameScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameSetupTest extends TestCase
{
    use RefreshDatabase;

    private function base(array $override = []): array
    {
        return array_merge([
            'level' => 10,
            'operations' => ['addition', 'multiplication'],
        ], $override);
    }

    /** @return array{0: User, 1: User, 2: string} */
    private function begin(array $settings = []): array
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();

        $code = $this->actingAs($host)->postJson('/api/game/rooms', $this->base($settings))
            ->assertCreated()->json('data.code');

        $this->actingAs($guest)->postJson('/api/game/rooms/join', ['code' => $code])->assertOk();
        $this->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertOk();
        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertOk();
        $this->postJson("/api/game/rooms/{$code}/start")->assertOk();

        $match = GameMatch::query()->latest('id')->firstOrFail();
        $this->travelTo($match->countdown_ends_at->copy()->addSecond());
        $this->getJson("/api/game/rooms/{$code}/match")->assertOk();

        return [$host, $guest, $code];
    }

    private function answer(string $code, User $user, GameQuestion $question, ?int $value = null)
    {
        return $this->actingAs($user)->postJson("/api/game/rooms/{$code}/answer", [
            'question_id' => $question->id,
            'answer' => $value ?? $question->correct_answer,
        ]);
    }

    public function test_defaults_and_custom_settings_are_stored(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/api/game/rooms', $this->base())
            ->assertCreated()
            ->assertJsonPath('data.settings.question_time_limit', 15)
            ->assertJsonPath('data.settings.question_mode', 'same');

        $this->actingAs(User::factory()->create())->postJson('/api/game/rooms', $this->base([
            'question_time_limit' => 30,
            'question_mode' => 'different',
        ]))
            ->assertCreated()
            ->assertJsonPath('data.settings.question_time_limit', 30)
            ->assertJsonPath('data.settings.question_mode', 'different');
    }

    public function test_time_and_mode_are_validated(): void
    {
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/game/rooms', $this->base(['question_time_limit' => 4]))->assertUnprocessable()->assertJsonValidationErrors(['question_time_limit']);
        $this->postJson('/api/game/rooms', $this->base(['question_time_limit' => 61]))->assertUnprocessable()->assertJsonValidationErrors(['question_time_limit']);
        $this->postJson('/api/game/rooms', $this->base(['question_time_limit' => 'abc']))->assertUnprocessable()->assertJsonValidationErrors(['question_time_limit']);
        $this->postJson('/api/game/rooms', $this->base(['question_mode' => 'acak']))->assertUnprocessable()->assertJsonValidationErrors(['question_mode']);
    }

    public function test_overview_exposes_time_limits(): void
    {
        $this->actingAs(User::factory()->create())->getJson('/api/game/overview')
            ->assertOk()
            ->assertJsonPath('data.limits.min_time', 5)
            ->assertJsonPath('data.limits.max_time', 60)
            ->assertJsonPath('data.limits.default_question_mode', 'same');
    }

    public function test_lookup_shows_time_and_mode(): void
    {
        $code = $this->actingAs(User::factory()->create())->postJson('/api/game/rooms', $this->base([
            'question_time_limit' => 20, 'question_mode' => 'different',
        ]))->json('data.code');

        $this->actingAs(User::factory()->create())->postJson('/api/game/rooms/lookup', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.settings.question_time_limit', 20)
            ->assertJsonPath('data.settings.question_mode', 'different');
    }

    public function test_time_limit_is_applied_to_questions(): void
    {
        $this->begin(['question_time_limit' => 10]);

        $question = GameQuestion::query()->latest('id')->firstOrFail();

        $this->assertTrue($question->expires_at->equalTo($question->issued_at->copy()->addSeconds(10)));
    }

    public function test_fast_bonus_window_scales_with_time_limit(): void
    {
        $scoring = new GameScoringService();

        $this->assertSame(3000, $scoring->fastWindowMs(15));
        $this->assertSame(1250, $scoring->fastWindowMs(5));
        $this->assertSame(3000, $scoring->fastWindowMs(60));
        $this->assertSame(2, $scoring->pullFor(900, 5));
        $this->assertSame(1, $scoring->pullFor(1500, 5));
    }

    public function test_same_mode_shares_one_question(): void
    {
        [$host, $guest, $code] = $this->begin(['question_mode' => 'same']);

        $this->assertDatabaseCount('game_questions', 1);

        $hostQ = $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")->json('data.question.id');
        $guestQ = $this->actingAs($guest)->getJson("/api/game/rooms/{$code}/match")->json('data.question.id');

        $this->assertSame($hostQ, $guestQ);
    }

    public function test_different_mode_gives_each_player_own_question(): void
    {
        [$host, $guest, $code] = $this->begin(['question_mode' => 'different']);

        $this->assertDatabaseCount('game_questions', 2);
        $this->assertDatabaseHas('game_questions', ['owner_id' => $host->id, 'number' => 1]);
        $this->assertDatabaseHas('game_questions', ['owner_id' => $guest->id, 'number' => 1]);

        $hostQ = GameQuestion::query()->where('owner_id', $host->id)->firstOrFail();
        $guestQ = GameQuestion::query()->where('owner_id', $guest->id)->firstOrFail();

        $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")
            ->assertJsonPath('data.question.id', $hostQ->id)
            ->assertJsonPath('data.settings.question_mode', 'different')
            ->assertJsonMissingPath('data.question.correct_answer');

        $this->actingAs($guest)->getJson("/api/game/rooms/{$code}/match")
            ->assertJsonPath('data.question.id', $guestQ->id)
            ->assertJsonPath('data.question.opponent_answered', false);
    }

    public function test_different_mode_answers_are_independent(): void
    {
        [$host, $guest, $code] = $this->begin(['question_mode' => 'different']);

        $hostQ = GameQuestion::query()->where('owner_id', $host->id)->firstOrFail();
        $guestQ = GameQuestion::query()->where('owner_id', $guest->id)->firstOrFail();

        // Host menjawab soalnya: tali ke kiri, soal host diganti, soal guest tidak tersentuh.
        $this->answer($code, $host, $hostQ)
            ->assertOk()
            ->assertJsonPath('result.correct', true)
            ->assertJsonPath('data.rope_position', -2)
            ->assertJsonPath('data.question.number', 2);

        $this->assertNull($guestQ->refresh()->closed_at);

        // Guest tidak boleh menjawab soal milik host.
        $this->answer($code, $guest, $hostQ)
            ->assertStatus(409)
            ->assertJsonPath('code', 'question_closed');

        // Guest salah: soal pribadinya langsung diganti, tali tidak bergerak.
        $this->answer($code, $guest, $guestQ, $guestQ->correct_answer + 1)
            ->assertOk()
            ->assertJsonPath('result.correct', false)
            ->assertJsonPath('data.rope_position', -2)
            ->assertJsonPath('data.question.number', 2);

        $this->assertNotNull($guestQ->refresh()->closed_at);
        $this->assertDatabaseHas('game_questions', ['owner_id' => $guest->id, 'number' => 2]);
        $this->assertDatabaseHas('game_questions', ['owner_id' => $host->id, 'number' => 2]);
    }

    public function test_different_mode_expiry_replaces_each_question(): void
    {
        [$host, , $code] = $this->begin(['question_mode' => 'different', 'question_time_limit' => 10]);

        $first = GameQuestion::query()->where('owner_id', $host->id)->firstOrFail();

        $this->travelTo($first->expires_at->copy()->addSecond());

        $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")
            ->assertOk()
            ->assertJsonPath('data.question.number', 2)
            ->assertJsonPath('data.rope_position', 0);

        $this->assertDatabaseCount('game_questions', 4);
    }

    public function test_different_mode_match_finishes_at_win_line(): void
    {
        [$host, $guest, $code] = $this->begin(['question_mode' => 'different']);

        GameMatch::query()->update(['rope_position' => 9]);

        $guestQ = GameQuestion::query()->where('owner_id', $guest->id)->firstOrFail();

        $this->answer($code, $guest, $guestQ)
            ->assertOk()
            ->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.rope_position', 10)
            ->assertJsonPath('data.winner.user_id', $guest->id)
            ->assertJsonPath('data.winner.side', PlayerSide::Right->value);
    }
}