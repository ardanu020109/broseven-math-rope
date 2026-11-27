<?php

namespace Database\Seeders;

use App\Enums\MathOperation;
use App\Enums\MatchStatus;
use App\Enums\PlayerSide;
use App\Enums\RoomStatus;
use App\Models\GameMatchPlayer;
use App\Models\GameRoom;
use App\Models\User;
use App\Models\UserGameStatistic;
use Illuminate\Database\Seeder;

class DemoMatchSeeder extends Seeder
{
    public function run(): void
    {
        $players = User::query()
            ->whereIn('email', ['player1@broseven.test', 'player2@broseven.test', 'player3@broseven.test', 'player4@broseven.test'])
            ->orderBy('id')
            ->get();

        if ($players->count() < 2) {
            $this->command?->warn('Akun demo belum ada. Jalankan DemoUserSeeder dulu.');

            return;
        }

        for ($i = 0; $i < 30; $i++) {
            [$a, $b] = $players->shuffle()->take(2)->values()->all();
            $winner = random_int(0, 1) ? $a : $b;
            $loser = $winner->is($a) ? $b : $a;
            $forfeit = random_int(1, 8) === 1;
            $duration = $forfeit ? random_int(20, 90) : random_int(45, 320);
            $at = now()->subDays(random_int(0, 20))->subMinutes(random_int(0, 600));
            $operations = collect(MathOperation::values())->shuffle()->take(random_int(1, 4))->values()->all();
            $winnerSide = $winner->is($a) ? PlayerSide::Left : PlayerSide::Right;

            $room = GameRoom::create([
                'code' => GameRoom::generateCode(),
                'host_id' => $a->id,
                'status' => RoomStatus::Finished,
                'level' => 10,
                'operations' => $operations,
            ]);

            $match = $room->matches()->create([
                'status' => $forfeit ? MatchStatus::Abandoned : MatchStatus::Finished,
                'level' => [10, 20, 50, 100][random_int(0, 3)],
                'operations' => $operations,
                'win_position' => 10,
                'question_time_limit' => [10, 15, 20, 30][random_int(0, 3)],
                'question_mode' => random_int(0, 1) ? 'same' : 'different',
                'wrong_answer_penalty' => (bool) random_int(0, 1),
                'rope_position' => $forfeit ? random_int(-6, 6) : ($winnerSide === PlayerSide::Left ? -10 : 10),
                'question_count' => random_int(8, 30),
                'winner_id' => $winner->id,
                'winner_side' => $winnerSide,
                'started_at' => $at->copy()->subSeconds($duration),
                'finished_at' => $at,
                'duration_seconds' => $duration,
            ]);

            $match->forceFill(['created_at' => $at->copy()->subSeconds($duration + 4), 'updated_at' => $at])->save();

            $match->players()->create([
                'user_id' => $winner->id, 'side' => $winnerSide, 'is_winner' => true,
                'score' => random_int(10, 18), 'correct_answers' => random_int(8, 14),
                'wrong_answers' => random_int(0, 3), 'total_response_ms' => random_int(9000, 30000),
            ]);

            $match->players()->create([
                'user_id' => $loser->id, 'side' => $winnerSide->opposite(), 'is_winner' => false,
                'left_early' => $forfeit, 'score' => random_int(3, 9),
                'correct_answers' => random_int(3, 9), 'wrong_answers' => random_int(1, 6),
                'total_response_ms' => random_int(9000, 30000),
            ]);
        }

        foreach ($players as $player) {
            $this->recalculate($player);
        }

        $this->command?->info('30 pertandingan demo dibuat dan statistik pemain demo dihitung ulang.');
    }

    private function recalculate(User $player): void
    {
        $rows = GameMatchPlayer::query()
            ->where('user_id', $player->id)
            ->whereHas('gameMatch', fn ($q) => $q->whereNotNull('winner_id')->whereIn('status', ['finished', 'abandoned']))
            ->with('gameMatch')
            ->get()
            ->sortBy(fn ($row) => $row->gameMatch->finished_at)
            ->values();

        $wins = $rows->where('is_winner', true)->count();
        $total = $rows->count();
        $streak = 0;
        $best = 0;

        foreach ($rows as $row) {
            $streak = $row->is_winner ? $streak + 1 : 0;
            $best = max($best, $streak);
        }

        UserGameStatistic::updateOrCreate(['user_id' => $player->id], [
            'total_matches' => $total,
            'wins' => $wins,
            'losses' => $total - $wins,
            'win_rate' => $total > 0 ? round($wins / $total * 100, 2) : 0,
            'correct_answers' => $rows->sum('correct_answers'),
            'wrong_answers' => $rows->sum('wrong_answers'),
            'current_win_streak' => $streak,
            'best_win_streak' => $best,
            'last_played_at' => $rows->last()?->gameMatch->finished_at,
        ]);
    }
}