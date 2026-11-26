<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\RoomStatus;
use App\Models\GameRoom;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserManagementService
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = User::query()->with('gameStatistic');

        if (filled($filters['search'] ?? null)) {
            $term = '%'.addcslashes(trim((string) $filters['search']), '%_\\').'%';

            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('username', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        $status = $filters['status'] ?? 'all';

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if (filled($filters['registered_from'] ?? null)) {
            $query->whereDate('created_at', '>=', $filters['registered_from']);
        }

        if (filled($filters['registered_to'] ?? null)) {
            $query->whereDate('created_at', '<=', $filters['registered_to']);
        }

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) ($filters['per_page'] ?? 10));
    }

    /**
     * Mengaktifkan atau menonaktifkan akun. Saat dinonaktifkan: sesi dihentikan,
     * remember-token diganti, dan pengguna dikeluarkan dari room/pertandingan aktif.
     */
    public function setStatus(User $target, bool $active): User
    {
        return DB::transaction(function () use ($target, $active) {
            $user = User::query()->whereKey($target->getKey())->lockForUpdate()->firstOrFail();

            if ($user->is_active === $active) {
                return $user;
            }

            if ($active) {
                $user->forceFill(['is_active' => true, 'deactivated_at' => null])->save();

                return $user;
            }

            $user->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
                'remember_token' => Str::random(60),
            ])->save();

            $this->revokeSessions($user);
            $this->releaseFromActiveGames($user);

            return $user;
        });
    }

    private function revokeSessions(User $user): void
    {
        if (config('session.driver') !== 'database') {
            return; // Middleware "active" tetap memaksa logout pada request berikutnya.
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())
            ->delete();
    }

    private function releaseFromActiveGames(User $user): void
    {
        $userId = $user->getKey();

        $rooms = GameRoom::query()
            ->active()
            ->where(function ($query) use ($userId) {
                $query->where('host_id', $userId)
                    ->orWhereHas('players', fn ($players) => $players->where('user_id', $userId));
            })
            ->lockForUpdate()
            ->get();

        foreach ($rooms as $room) {
            if ($room->status === RoomStatus::Playing) {
                $this->abandonMatch($room, $user);

                continue;
            }

            if ($room->host_id === $userId) {
                $room->update(['status' => RoomStatus::Cancelled, 'cancelled_at' => now()]);

                continue;
            }

            $room->players()->where('user_id', $userId)->delete();
            $room->players()->update(['is_ready' => false]);
            $room->update(['status' => RoomStatus::Waiting]);
        }
    }

    private function abandonMatch(GameRoom $room, User $user): void
    {
        $match = $room->matches()
            ->whereIn('status', [MatchStatus::Countdown->value, MatchStatus::Playing->value])
            ->latest('id')
            ->lockForUpdate()
            ->first();

        $opponent = $room->players()->where('user_id', '!=', $user->getKey())->first();

        if ($match) {
            $match->players()->where('user_id', $user->getKey())->update(['left_early' => true]);

            if ($opponent) {
                $match->players()->where('user_id', $opponent->user_id)->update(['is_winner' => true]);
            }

            $match->update([
                'status' => MatchStatus::Abandoned,
                'winner_id' => $opponent?->user_id,
                'winner_side' => $opponent?->side,
                'finished_at' => now(),
                'duration_seconds' => $match->started_at
                    ? (int) abs($match->started_at->diffInSeconds(now()))
                    : null,
            ]);
        }

        $room->update(['status' => RoomStatus::Finished, 'finished_at' => now()]);
    }
}