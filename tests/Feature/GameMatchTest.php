<?php

namespace Tests\Feature;

use App\Enums\PlayerSide;
use App\Models\GameMatch;
use App\Models\GameQuestion;
use App\Models\User;
use App\Services\GameScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class GameMatchTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: User, 1: User, 2: string} */
    private function readyRoom(array $settings = []): array
    {
        $host = User::factory()->create();
        $guest = User::factory()->create();

        $code = $this->actingAs($host)->postJson('/api/game/rooms', array_merge([
            'level' => 10,
            'operations' => ['multiplication', 'addition', 'subtraction', 'division'],
            'wrong_answer_penalty' => false,
        ], $settings))->assertCreated()->json('data.code');

        $this->actingAs($guest)->postJson('/api/game/rooms/join', ['code' => $code])->assertOk();
        $this->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertOk();
        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/ready", ['ready' => true])->assertOk();

        return [$host, $guest, $code];
    }

    /** Pertandingan berjalan; waktu dimajukan 1 detik setelah countdown (jawaban cepat = tarikan 2). */
    private function begin(array $settings = []): array
    {
        [$host, $guest, $code] = $this->readyRoom($settings);

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/start")->assertOk();

        $match = GameMatch::query()->latest('id')->firstOrFail();
        $this->travelTo($match->countdown_ends_at->copy()->addSecond());
        $this->getJson("/api/game/rooms/{$code}/match")->assertOk();

        return [$host, $guest, $code];
    }

    private function question(): GameQuestion
    {
        return GameQuestion::query()->latest('id')->firstOrFail();
    }

    private function answer(string $code, User $user, int $answer, ?int $questionId = null): TestResponse
    {
        return $this->actingAs($user)->postJson("/api/game/rooms/{$code}/answer", [
            'question_id' => $questionId ?? $this->question()->id,
            'answer' => $answer,
        ]);
    }

    public function test_scoring_rules(): void
    {
        $scoring = new GameScoringService();

        $this->assertSame(2, $scoring->pullFor(1000));
        $this->assertSame(1, $scoring->pullFor(9000));
        $this->assertSame(-10, $scoring->move(-9, PlayerSide::Left, 5, 10));
        $this->assertSame(10, $scoring->move(9, PlayerSide::Right, 2, 10));
        $this->assertSame(1, $scoring->move(0, PlayerSide::Left, -1, 10));
        $this->assertSame(PlayerSide::Left, $scoring->winnerSide(-10, 10));
        $this->assertSame(PlayerSide::Right, $scoring->winnerSide(10, 10));
        $this->assertNull($scoring->winnerSide(3, 10));
    }

    public function test_match_state_requires_started_match_and_membership(): void
    {
        [$host, , $code] = $this->readyRoom();

        $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")->assertNotFound()->assertJsonPath('code', 'no_match');

        $this->actingAs(User::factory()->create())->getJson("/api/game/rooms/{$code}/match")->assertForbidden();
    }

    public function test_only_host_can_start_and_room_must_be_ready(): void
    {
        [$host, $guest, $code] = $this->readyRoom();

        $this->actingAs($guest)->postJson("/api/game/rooms/{$code}/start")->assertForbidden()->assertJsonPath('code', 'only_host');

        $soloCode = $this->actingAs(User::factory()->create())->postJson('/api/game/rooms', [
            'level' => 10, 'operations' => ['addition'],
        ])->json('data.code');

        $this->postJson("/api/game/rooms/{$soloCode}/start")->assertStatus(409)->assertJsonPath('code', 'room_not_ready');

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/start")
            ->assertOk()
            ->assertJsonPath('data.status', 'countdown')
            ->assertJsonPath('data.question', null);

        $this->assertDatabaseHas('game_rooms', ['code' => $code, 'status' => 'playing']);
        $this->assertDatabaseCount('game_match_players', 2);
    }

    public function test_first_question_has_single_operator_and_hides_answer(): void
    {
        [$host, , $code] = $this->begin();

        $response = $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")
            ->assertOk()
            ->assertJsonPath('data.status', 'playing')
            ->assertJsonPath('data.question.number', 1)
            ->assertJsonMissingPath('data.question.correct_answer');

        $this->assertMatchesRegularExpression('/^\d+ [×+−÷] \d+$/u', $response->json('data.question.text'));
    }

    public function test_questions_only_use_selected_operations(): void
    {
        [$host, , $code] = $this->begin(['operations' => ['addition']]);

        $text = $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")->json('data.question.text');

        $this->assertMatchesRegularExpression('/^\d+ \+ \d+$/u', $text);
    }

    public function test_correct_answer_pulls_rope_toward_player(): void
    {
        [$host, $guest, $code] = $this->begin();

        $this->answer($code, $host, $this->question()->correct_answer)
            ->assertOk()
            ->assertJsonPath('result.correct', true)
            ->assertJsonPath('result.pull', 2)
            ->assertJsonPath('data.rope_position', -2)
            ->assertJsonPath('data.question.number', 2)
            ->assertJsonPath('data.question.started', false)
            ->assertJsonPath('data.question.text', null);

        $this->travelTo(now()->copy()->addSeconds(6));

        $this->answer($code, $guest, $this->question()->correct_answer)
            ->assertOk()
            ->assertJsonPath('result.pull', 1)
            ->assertJsonPath('data.rope_position', -1);
    }

    public function test_answer_before_question_starts_is_rejected(): void
    {
        [$host, $guest, $code] = $this->begin();

        $this->answer($code, $host, $this->question()->correct_answer)->assertOk();

        $this->answer($code, $guest, $this->question()->correct_answer)
            ->assertStatus(409)
            ->assertJsonPath('code', 'question_not_started');
    }

    public function test_wrong_answer_gives_no_pull_and_cannot_be_retried(): void
    {
        [$host, $guest, $code] = $this->begin();
        $correct = $this->question()->correct_answer;

        $this->answer($code, $host, $correct + 1)
            ->assertOk()
            ->assertJsonPath('result.correct', false)
            ->assertJsonPath('result.pull', 0)
            ->assertJsonPath('data.rope_position', 0)
            ->assertJsonPath('data.question.my_answered', true);

        $this->answer($code, $host, $correct)->assertStatus(409)->assertJsonPath('code', 'already_answered');

        $this->answer($code, $guest, $correct)->assertOk()->assertJsonPath('data.rope_position', 2);
    }

    public function test_wrong_answer_penalty_moves_rope_to_opponent(): void
    {
        [$host, , $code] = $this->begin(['wrong_answer_penalty' => true]);

        $this->answer($code, $host, $this->question()->correct_answer + 1)
            ->assertOk()
            ->assertJsonPath('result.pull', -1)
            ->assertJsonPath('data.rope_position', 1);
    }

    public function test_question_closes_when_both_players_answer_wrong(): void
    {
        [$host, $guest, $code] = $this->begin();
        $wrong = $this->question()->correct_answer + 1;

        $this->answer($code, $host, $wrong)->assertOk()->assertJsonPath('data.question.number', 1);
        $this->answer($code, $guest, $wrong)->assertOk()->assertJsonPath('data.question.number', 2);
    }

    public function test_stale_question_answers_are_rejected(): void
    {
        [$host, $guest, $code] = $this->begin();
        $first = $this->question();

        $this->answer($code, $host, $first->correct_answer)->assertOk();

        $this->answer($code, $guest, $first->correct_answer, $first->id)
            ->assertStatus(409)
            ->assertJsonPath('code', 'question_closed');
    }

    public function test_answer_payload_is_validated(): void
    {
        [$host, , $code] = $this->begin();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/answer", ['question_id' => $this->question()->id, 'answer' => 'abc'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['answer']);

        $this->actingAs(User::factory()->create())->postJson("/api/game/rooms/{$code}/answer", ['question_id' => 1, 'answer' => 1])
            ->assertForbidden();
    }

    public function test_expired_question_is_replaced_without_pull(): void
    {
        [$host, , $code] = $this->begin();
        $first = $this->question();

        $this->travelTo($first->expires_at->copy()->addSecond());

        $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")
            ->assertOk()
            ->assertJsonPath('data.question.number', 2)
            ->assertJsonPath('data.rope_position', 0)
            ->assertJsonPath('data.last_result.number', 1)
            ->assertJsonPath('data.last_result.winner_user_id', null);
    }

    public function test_rope_is_clamped_and_match_finishes_at_win_line(): void
    {
        [$host, $guest, $code] = $this->begin();

        GameMatch::query()->update(['rope_position' => -9]);

        $this->answer($code, $host, $this->question()->correct_answer)
            ->assertOk()
            ->assertJsonPath('data.rope_position', -10)
            ->assertJsonPath('data.status', 'finished')
            ->assertJsonPath('data.winner.user_id', $host->id)
            ->assertJsonPath('data.winner.side', 'left')
            ->assertJsonPath('data.finish_reason', 'rope');

        $this->assertDatabaseHas('game_rooms', ['code' => $code, 'status' => 'finished']);
        $this->assertDatabaseHas('user_game_statistics', ['user_id' => $host->id, 'wins' => 1, 'losses' => 0, 'total_matches' => 1]);
        $this->assertDatabaseHas('user_game_statistics', ['user_id' => $guest->id, 'wins' => 0, 'losses' => 1, 'total_matches' => 1]);

        $this->answer($code, $guest, 1)->assertStatus(409)->assertJsonPath('code', 'match_not_playing');
    }

    public function test_leaving_during_match_forfeits_it(): void
    {
        [$host, $guest, $code] = $this->begin();

        $this->actingAs($guest)->postJson("/api/game/rooms/{$code}/leave")->assertOk();

        $this->assertDatabaseHas('game_matches', ['status' => 'abandoned', 'winner_id' => $host->id]);
        $this->assertDatabaseHas('game_rooms', ['code' => $code, 'status' => 'finished']);
        $this->assertDatabaseHas('user_game_statistics', ['user_id' => $host->id, 'wins' => 1]);
        $this->assertDatabaseHas('user_game_statistics', ['user_id' => $guest->id, 'losses' => 1]);

        $this->actingAs($host)->getJson("/api/game/rooms/{$code}/match")
            ->assertOk()
            ->assertJsonPath('data.finish_reason', 'forfeit');
    }

    public function test_leaving_during_countdown_cancels_without_statistics(): void
    {
        [$host, $guest, $code] = $this->readyRoom();

        $this->actingAs($host)->postJson("/api/game/rooms/{$code}/start")->assertOk();
        $this->actingAs($guest)->postJson("/api/game/rooms/{$code}/leave")->assertOk();

        $this->assertDatabaseHas('game_matches', ['status' => 'abandoned', 'winner_id' => null]);
        $this->assertDatabaseHas('user_game_statistics', ['user_id' => $host->id, 'total_matches' => 0]);
    }
}