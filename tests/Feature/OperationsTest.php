<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\PlayerSide;
use App\Enums\RoomStatus;
use App\Models\GameAnswer;
use App\Models\GameRoom;
use App\Models\User;
use App\Models\WebsiteSetting;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private function makeRoom(RoomStatus $status, CarbonInterface $seen, bool $withMatch = false): GameRoom
    {
        $host = User::factory()->create();

        $room = GameRoom::create([
            'code' => GameRoom::generateCode(),
            'host_id' => $host->id,
            'status' => $status,
            'level' => 10,
            'operations' => ['addition'],
        ]);

        $room->players()->create([
            'user_id' => $host->id,
            'side' => PlayerSide::Left,
            'joined_at' => $seen,
            'last_seen_at' => $seen,
        ]);

        if ($withMatch) {
            $match = $room->matches()->create([
                'status' => MatchStatus::Playing,
                'level' => 10,
                'operations' => ['addition'],
                'started_at' => $seen,
            ]);

            $match->players()->create(['user_id' => $host->id, 'side' => PlayerSide::Left]);
        }

        return $room;
    }

    public function test_cleanup_cancels_abandoned_waiting_rooms_only(): void
    {
        $stale = $this->makeRoom(RoomStatus::Waiting, now()->subHour());
        $fresh = $this->makeRoom(RoomStatus::Waiting, now()->subMinutes(5));

        $this->artisan('broseven:cleanup-rooms', ['--minutes' => 30])->assertSuccessful();

        $this->assertSame(RoomStatus::Cancelled, $stale->refresh()->status);
        $this->assertSame(RoomStatus::Waiting, $fresh->refresh()->status);
    }

    public function test_cleanup_abandons_stale_running_matches_without_touching_statistics(): void
    {
        $room = $this->makeRoom(RoomStatus::Playing, now()->subHour(), true);

        $this->artisan('broseven:cleanup-rooms')->assertSuccessful();

        $this->assertSame(RoomStatus::Finished, $room->refresh()->status);
        $this->assertDatabaseHas('game_matches', [
            'game_room_id' => $room->id,
            'status' => 'abandoned',
            'winner_id' => null,
        ]);
        $this->assertDatabaseCount('user_game_statistics', 0);
    }

    public function test_audit_fails_when_configuration_is_not_production_ready(): void
    {
        config(['app.env' => 'production', 'app.debug' => true]);

        $this->artisan('broseven:audit')->assertFailed();
    }

    public function test_database_rejects_duplicate_answers(): void
    {
        $room = $this->makeRoom(RoomStatus::Playing, now(), true);
        $match = $room->matches()->firstOrFail();

        $question = $match->questions()->create([
            'owner_id' => 0,
            'number' => 1,
            'operation' => 'addition',
            'operand_a' => 1,
            'operand_b' => 2,
            'correct_answer' => 3,
            'issued_at' => now(),
            'expires_at' => now()->addSeconds(15),
        ]);

        $payload = [
            'game_question_id' => $question->id,
            'game_match_id' => $match->id,
            'user_id' => $room->host_id,
            'answer' => 3,
            'is_correct' => true,
            'response_time_ms' => 900,
            'pull_amount' => 2,
            'submitted_at' => now(),
        ];

        GameAnswer::create($payload);

        $this->expectException(QueryException::class);
        GameAnswer::create($payload);
    }

    public function test_public_site_cache_is_invalidated_when_settings_change(): void
    {
        $this->getJson('/api/public/site')
            ->assertOk()
            ->assertJsonPath('data.settings.site_name', 'BroSeven! Math Rope');

        WebsiteSetting::updateOrCreate(
            ['key' => 'site_name'],
            ['group' => 'general', 'type' => 'text', 'value' => 'Nama Baru']
        );

        $this->getJson('/api/public/site')->assertJsonPath('data.settings.site_name', 'Nama Baru');
    }
}