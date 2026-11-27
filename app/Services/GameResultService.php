<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\PlayerSide;
use App\Enums\RoomStatus;
use App\Models\GameMatch;
use App\Models\UserGameStatistic;
use Illuminate\Support\Collection;

class GameResultService
{
    /**
     * Menutup pertandingan: pemenang, durasi, status room, dan statistik pemain.
     * Dipanggil di dalam transaksi yang sudah mengunci pertandingan.
     */
    public function finish(GameMatch $match, ?PlayerSide $winnerSide, MatchStatus $status, bool $countStats = true): void
    {
        $now = now();
        $players = $match->players()->get();
        $winner = $winnerSide ? $players->first(fn ($p) => $p->side === $winnerSide) : null;

        foreach ($players as $player) {
            $player->update(['is_winner' => $winner !== null && $winner->id === $player->id]);
        }

        $match->update([
            'status' => $status,
            'winner_id' => $winner?->user_id,
            'winner_side' => $winnerSide,
            'finished_at' => $now,
            'duration_seconds' => $match->started_at
                ? max(0, (int) $match->started_at->diffInSeconds($now))
                : null,
        ]);

        $match->room->update(['status' => RoomStatus::Finished, 'finished_at' => $now]);
        app(GameBroadcaster::class)->finished($match);

        if ($countStats && $winner) {
            $this->recordStatistics($players, $now);
        }
    }

    private function recordStatistics(Collection $players, $now): void
    {
        // Urutan kunci konsisten (user_id naik) agar tidak terjadi deadlock.
        foreach ($players->sortBy('user_id') as $player) {
            $stat = UserGameStatistic::query()->where('user_id', $player->user_id)->lockForUpdate()->first()
                ?? UserGameStatistic::create(['user_id' => $player->user_id]);

            $won = (bool) $player->is_winner;
            $total = $stat->total_matches + 1;
            $wins = $stat->wins + ($won ? 1 : 0);
            $streak = $won ? $stat->current_win_streak + 1 : 0;

            $stat->update([
                'total_matches' => $total,
                'wins' => $wins,
                'losses' => $stat->losses + ($won ? 0 : 1),
                'win_rate' => round($wins / $total * 100, 2),
                'correct_answers' => $stat->correct_answers + $player->correct_answers,
                'wrong_answers' => $stat->wrong_answers + $player->wrong_answers,
                'current_win_streak' => $streak,
                'best_win_streak' => max($stat->best_win_streak, $streak),
                'last_played_at' => $now,
            ]);
        }
    }
}