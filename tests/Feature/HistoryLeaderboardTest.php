<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\PlayerSide;
use App\Enums\RoomStatus;
use App\Enums\UserRole;
use App\Models\GameAnswer;
use App\Models\GameMatch;
use App\Models\GameRoom;
use App\Models\User;
use App\Models\UserGameStatistic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryLeaderboardTest extends TestCase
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

    private function stats(User $user, int $wins, int $losses, array $extra = []): void
    {
        $total = $wins + $losses;

        UserGameStatistic::updateOrCreate(['user_id' => $user->id], array_merge([
            'total_matches' => $total,
            'wins' => $wins,
            'losses' => $losses,
            'win_rate' => $total > 0 ? round($wins / $total * 100, 2) : 0,
        ], $extra));
    }

    private function makeMatch(User $winner, User $loser, array $override = []): GameMatch
    {
        $room = GameRoom::create([
            'code' => GameRoom::generateCode(),
            'host_id' => $winner->id,
            'status' => RoomStatus::Finished,
            'level' => 10,
            'operations' => ['addition'],
        ]);

        $match = $room->matches()->create(array_merge([
            'status' => MatchStatus::Finished,
            'level' => 20,
            'operations' => ['addition', 'division'],
            'win_position' => 10,
            'question_time_limit' => 15,
            'question_mode' => 'same',
            'rope_position' => -10,
            'winner_id' => $winner->id,
            'winner_side' => PlayerSide::Left,
            'started_at' => now()->subMinutes(2),
            'finished_at' => now(),
            'duration_seconds' => 75,
        ], $override));

        $match->players()->create([
            'user_id' => $winner->id, 'side' => PlayerSide::Left, 'score' => 12,
            'correct_answers' => 9, 'wrong_answers' => 1, 'total_response_ms' => 18000, 'is_winner' => true,
        ]);

        $match->players()->create([
            'user_id' => $loser->id, 'side' => PlayerSide::Right, 'score' => 5,
            'correct_answers' => 5, 'wrong_answers' => 3, 'total_response_ms' => 20000, 'is_winner' => false,
        ]);

        return $match;
    }

    /* ----- Riwayat ----- */

    public function test_history_lists_only_own_finished_matches_newest_first(): void
    {
        [$a, $b, $c] = [$this->player(), $this->player(), $this->player()];

        $old = $this->makeMatch($a, $b, ['finished_at' => now()->subDays(2)]);
        $new = $this->makeMatch($b, $a, ['finished_at' => now()->subDay(), 'level' => 50]);
        $this->makeMatch($b, $c);
        $this->makeMatch($a, $b, ['status' => MatchStatus::Abandoned, 'winner_id' => null, 'winner_side' => null]);
        $this->makeMatch($a, $b, ['status' => MatchStatus::Playing]);

        $this->actingAs($a)->getJson('/api/game/history')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $new->id)
            ->assertJsonPath('data.0.result', 'loss')
            ->assertJsonPath('data.0.level', 50)
            ->assertJsonPath('data.0.opponent.name', $b->name)
            ->assertJsonPath('data.1.id', $old->id)
            ->assertJsonPath('data.1.result', 'win')
            ->assertJsonPath('data.1.finish_reason', 'rope')
            ->assertJsonPath('data.1.operations', ['addition', 'division'])
            ->assertJsonPath('data.1.duration_seconds', 75)
            ->assertJsonPath('data.1.me.correct_answers', 9)
            ->assertJsonPath('data.1.opponent_stats.correct_answers', 5)
            ->assertJsonPath('data.1.me.avg_response_ms', 2000);

        $this->actingAs($c)->getJson('/api/game/history')->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_forfeit_matches_are_marked(): void
    {
        [$a, $b] = [$this->player(), $this->player()];
        $this->makeMatch($a, $b, ['status' => MatchStatus::Abandoned]);

        $this->actingAs($a)->getJson('/api/game/history')
            ->assertOk()
            ->assertJsonPath('data.0.finish_reason', 'forfeit');
    }

    public function test_history_filters_by_result_and_date(): void
    {
        [$a, $b] = [$this->player(), $this->player()];

        $this->makeMatch($a, $b, ['finished_at' => now()->subDays(5)]);
        $this->makeMatch($b, $a, ['finished_at' => now()->subDay()]);

        $this->actingAs($a);

        $this->getJson('/api/game/history?result=win')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.result', 'win');
        $this->getJson('/api/game/history?result=loss')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.result', 'loss');
        $this->getJson('/api/game/history?from='.now()->subDays(2)->toDateString())->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/game/history?to='.now()->subDays(3)->toDateString())->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/game/history?result=ngawur')->assertUnprocessable()->assertJsonValidationErrors(['result']);
        $this->getJson('/api/game/history?per_page=2')->assertUnprocessable()->assertJsonValidationErrors(['per_page']);
    }

    public function test_history_requires_player_login(): void
    {
        $this->getJson('/api/game/history')->assertUnauthorized();
        $this->actingAs($this->admin())->getJson('/api/game/history')->assertForbidden();
    }

    /* ----- Leaderboard ----- */

    /** @return array<string, User> */
    private function seedBoard(): array
    {
        $u = [
            'a' => $this->player(), 'd' => $this->player(), 'b' => $this->player(),
            'c' => $this->player(), 'inactive' => $this->player(), 'none' => $this->player(),
            'admin' => $this->admin(),
        ];

        $this->stats($u['a'], 10, 0);
        $this->stats($u['d'], 10, 0);
        $this->stats($u['b'], 10, 10);
        $this->stats($u['c'], 3, 0);
        $this->stats($u['inactive'], 50, 0);
        $this->stats($u['admin'], 99, 0);
        $u['inactive']->forceFill(['is_active' => false])->save();

        return $u;
    }

    private function ids(array $entries): array
    {
        return array_column(array_column($entries, 'user'), 'id');
    }

    public function test_leaderboard_orders_and_shares_ranks_on_ties(): void
    {
        $u = $this->seedBoard();
        $this->actingAs($u['c']);

        $wins = $this->getJson('/api/game/leaderboard?sort=wins')->assertOk()->json('data.entries');
        $this->assertSame([$u['a']->id, $u['d']->id, $u['b']->id, $u['c']->id], $this->ids($wins));
        $this->assertSame([1, 1, 3, 4], array_column($wins, 'rank'));

        $matches = $this->getJson('/api/game/leaderboard?sort=matches')->json('data.entries');
        $this->assertSame([$u['b']->id, $u['a']->id, $u['d']->id, $u['c']->id], $this->ids($matches));
        $this->assertSame([1, 2, 2, 4], array_column($matches, 'rank'));
    }

    public function test_win_rate_board_requires_minimum_matches(): void
    {
        $u = $this->seedBoard();
        $this->actingAs($u['c']);

        $rate = $this->getJson('/api/game/leaderboard?sort=win_rate')
            ->assertOk()
            ->assertJsonPath('data.min_matches', 5)
            ->json('data.entries');

        $this->assertSame([$u['a']->id, $u['d']->id, $u['b']->id], $this->ids($rate));
        $this->assertSame([1, 1, 3], array_column($rate, 'rank'));
    }

    public function test_leaderboard_excludes_inactive_admin_and_players_without_matches(): void
    {
        $u = $this->seedBoard();

        $ids = $this->ids($this->actingAs($u['a'])->getJson('/api/game/leaderboard?sort=wins')->json('data.entries'));

        $this->assertNotContains($u['inactive']->id, $ids);
        $this->assertNotContains($u['admin']->id, $ids);
        $this->assertNotContains($u['none']->id, $ids);
    }

    public function test_leaderboard_reports_my_standing(): void
    {
        $u = $this->seedBoard();

        $response = $this->actingAs($u['a'])->getJson('/api/game/leaderboard?sort=wins')->assertOk();
        $this->assertTrue($response->json('data.entries.0.is_me'));
        $response->assertJsonPath('data.me.rank', 1);

        $this->actingAs($u['c']);
        $this->getJson('/api/game/leaderboard?sort=wins')->assertJsonPath('data.me.rank', 4);
        $this->getJson('/api/game/leaderboard?sort=win_rate')->assertJsonPath('data.me.rank', null)->assertJsonPath('data.me.min_matches', 5);

        $this->actingAs($u['none'])->getJson('/api/game/leaderboard')->assertJsonPath('data.me.rank', null);
    }

    public function test_standing_is_correct_even_outside_the_listed_limit(): void
    {
        $u = $this->seedBoard();

        $this->actingAs($u['c'])->getJson('/api/game/leaderboard?sort=wins&limit=3')
            ->assertOk()
            ->assertJsonCount(3, 'data.entries')
            ->assertJsonPath('data.me.rank', 4);
    }

    public function test_leaderboard_validates_input_and_requires_player(): void
    {
        $this->getJson('/api/game/leaderboard')->assertUnauthorized();

        $this->actingAs($this->player());
        $this->getJson('/api/game/leaderboard?sort=ngawur')->assertUnprocessable()->assertJsonValidationErrors(['sort']);
        $this->getJson('/api/game/leaderboard?limit=1000')->assertUnprocessable()->assertJsonValidationErrors(['limit']);
        $this->getJson('/api/game/leaderboard?limit=2')->assertUnprocessable()->assertJsonValidationErrors(['limit']);

        $this->actingAs($this->admin())->getJson('/api/game/leaderboard')->assertForbidden();
    }

    public function test_overview_includes_rank_and_accuracy(): void
    {
        $user = $this->player();
        $this->stats($user, 6, 2, ['correct_answers' => 30, 'wrong_answers' => 10]);

        $this->actingAs($user)->getJson('/api/game/overview')
            ->assertOk()
            ->assertJsonPath('data.rank', 1)
            ->assertJsonPath('data.statistics.accuracy', 75.0)
            ->assertJsonPath('data.statistics.correct_answers', 30);
    }

    /* ----- Statistik admin ----- */

    public function test_admin_game_stats_summarize_matches_and_answers(): void
    {
        [$a, $b] = [$this->player(), $this->player()];
        $match = $this->makeMatch($a, $b);

        $question = $match->questions()->create([
            'owner_id' => 0, 'number' => 1, 'operation' => 'addition',
            'operand_a' => 1, 'operand_b' => 2, 'correct_answer' => 3,
            'issued_at' => now(), 'expires_at' => now()->addSeconds(15),
        ]);

        GameAnswer::create([
            'game_question_id' => $question->id, 'game_match_id' => $match->id, 'user_id' => $a->id,
            'answer' => 3, 'is_correct' => true, 'response_time_ms' => 1200, 'pull_amount' => 2, 'submitted_at' => now(),
        ]);
        GameAnswer::create([
            'game_question_id' => $question->id, 'game_match_id' => $match->id, 'user_id' => $b->id,
            'answer' => 4, 'is_correct' => false, 'response_time_ms' => 3000, 'pull_amount' => 0, 'submitted_at' => now(),
        ]);

        $this->actingAs($this->admin())->getJson('/api/admin/game-stats')
            ->assertOk()
            ->assertJsonPath('data.days', 14)
            ->assertJsonPath('data.matches.total', 1)
            ->assertJsonPath('data.matches.finished', 1)
            ->assertJsonPath('data.matches.avg_duration_seconds', 75)
            ->assertJsonPath('data.answers.total', 2)
            ->assertJsonPath('data.answers.correct', 1)
            ->assertJsonPath('data.answers.accuracy', 50.0)
            ->assertJsonPath('data.answers.avg_response_ms', 1200)
            ->assertJsonPath('data.by_operation.1.operation', 'addition')
            ->assertJsonPath('data.by_operation.1.answers', 2)
            ->assertJsonPath('data.by_operation.1.accuracy', 50.0)
            ->assertJsonPath('data.by_operation.0.accuracy', null)
            ->assertJsonPath('data.by_mode.same', 1)
            ->assertJsonCount(14, 'data.activity');

        $this->getJson('/api/admin/game-stats?days=7')->assertOk()->assertJsonCount(7, 'data.activity');
        $this->getJson('/api/admin/game-stats?days=5')->assertUnprocessable()->assertJsonValidationErrors(['days']);
    }

    public function test_regular_user_cannot_read_admin_game_stats(): void
    {
        $this->getJson('/api/admin/game-stats')->assertUnauthorized();
        $this->actingAs($this->player())->getJson('/api/admin/game-stats')->assertForbidden();
    }
}