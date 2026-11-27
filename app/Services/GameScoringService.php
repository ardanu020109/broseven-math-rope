<?php

namespace App\Services;

use App\Enums\PlayerSide;

class GameScoringService
{
    /** Tarikan untuk jawaban benar: dasar + bonus kecil bila cepat. */
    public function pullFor(int $responseMs): int
    {
        $base = (int) config('broseven.game.base_pull', 1);
        $fast = $responseMs <= (int) config('broseven.game.fast_answer_ms', 3000);

        return $base + ($fast ? (int) config('broseven.game.bonus_pull', 1) : 0);
    }

    public function penalty(): int
    {
        return (int) config('broseven.game.wrong_penalty', 1);
    }

    /**
     * Pull positif menarik ke sisi pemain, negatif mendorong ke sisi lawan.
     * Kiri = arah negatif, kanan = arah positif. Hasil dibatasi pada ±win.
     */
    public function move(int $rope, PlayerSide $side, int $pull, int $win): int
    {
        return max(-$win, min($win, $rope + $side->direction() * $pull));
    }

    public function winnerSide(int $rope, int $win): ?PlayerSide
    {
        return match (true) {
            $rope <= -$win => PlayerSide::Left,
            $rope >= $win => PlayerSide::Right,
            default => null,
        };
    }
}