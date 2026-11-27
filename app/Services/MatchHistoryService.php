<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class MatchHistoryService
{
    /**
     * Riwayat milik satu pemain: hanya pertandingan yang punya pemenang.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $uid = $user->id;

        $query = GameMatch::query()
            ->with('players.user')
            ->whereIn('status', [MatchStatus::Finished->value, MatchStatus::Abandoned->value])
            ->whereNotNull('winner_id')
            ->whereHas('players', fn ($players) => $players->where('user_id', $uid));

        match ($filters['result'] ?? 'all') {
            'win' => $query->where('winner_id', $uid),
            'loss' => $query->where('winner_id', '!=', $uid),
            default => null,
        };

        if (filled($filters['from'] ?? null)) {
            $query->whereDate('finished_at', '>=', $filters['from']);
        }

        if (filled($filters['to'] ?? null)) {
            $query->whereDate('finished_at', '<=', $filters['to']);
        }

        return $query
            ->orderByDesc('finished_at')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 10));
    }
}