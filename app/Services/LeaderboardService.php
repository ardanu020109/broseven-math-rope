<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserGameStatistic;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

class LeaderboardService
{
    public const SORTS = ['wins', 'win_rate', 'matches'];

    /** Urutan penentu per papan (kolom pertama = utama). */
    private const ORDER = [
        'wins' => ['wins', 'win_rate', 'total_matches'],
        'win_rate' => ['win_rate', 'wins', 'total_matches'],
        'matches' => ['total_matches', 'wins', 'win_rate'],
    ];

    public function minMatches(string $sort): int
    {
        return $sort === 'win_rate'
            ? (int) config('broseven.leaderboard.min_matches_for_rate', 5)
            : 1;
    }

    /**
     * @return array<string, mixed>
     */
    public function board(string $sort, int $limit, ?User $viewer = null): array
    {
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'wins';
        $columns = self::ORDER[$sort];
        $max = (int) config('broseven.leaderboard.max_entries', 50);

        $query = $this->eligible($sort)->with('user:id,name,username,avatar_path');

        foreach ($columns as $column) {
            $query->orderByDesc("user_game_statistics.{$column}");
        }

        $rows = $query
            ->orderBy('user_game_statistics.user_id')
            ->limit(max(1, min($limit, $max)))
            ->get()
            ->values();

        $entries = [];
        $rank = 0;
        $previous = null;

        foreach ($rows as $index => $row) {
            $tuple = array_map(fn (string $column) => (float) $row->{$column}, $columns);

            // Nilai identik berbagi peringkat yang sama (1, 1, 3, ...).
            if ($tuple !== $previous) {
                $rank = $index + 1;
                $previous = $tuple;
            }

            $entries[] = [
                'rank' => $rank,
                'user' => [
                    'id' => $row->user_id,
                    'name' => $row->user->name,
                    'username' => $row->user->username,
                    'avatar_url' => $row->user->avatar_path
                        ? Storage::disk('public')->url($row->user->avatar_path)
                        : null,
                ],
                'wins' => $row->wins,
                'losses' => $row->losses,
                'total_matches' => $row->total_matches,
                'win_rate' => (float) $row->win_rate,
                'best_win_streak' => $row->best_win_streak,
                'is_me' => $viewer !== null && $viewer->id === $row->user_id,
            ];
        }

        return [
            'sort' => $sort,
            'min_matches' => $this->minMatches($sort),
            'entries' => $entries,
        ];
    }

    /**
     * Posisi satu pemain, dihitung dari jumlah pemain yang lebih baik secara ketat,
     * sehingga tetap akurat walau berada di luar daftar teratas.
     *
     * @return array<string, mixed>
     */
    public function standing(User $user, string $sort): array
    {
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'wins';
        $min = $this->minMatches($sort);
        $stat = UserGameStatistic::query()->where('user_id', $user->id)->first();

        $base = [
            // rank ditentukan di bawah (operator + mempertahankan nilai sisi kiri)
            'total_matches' => $stat?->total_matches ?? 0,
            'min_matches' => $min,
        ];

        if (! $stat || $stat->total_matches < $min || ! $user->isActive() || $user->isSuperAdmin()) {
            return $base + ['rank' => null];
        }

        [$c0, $c1, $c2] = self::ORDER[$sort];
        [$v0, $v1, $v2] = [(float) $stat->{$c0}, (float) $stat->{$c1}, (float) $stat->{$c2}];
        $col = fn (string $column) => "user_game_statistics.{$column}";

        $better = $this->eligible($sort)->where(function (Builder $q) use ($col, $c0, $c1, $c2, $v0, $v1, $v2) {
            $q->where($col($c0), '>', $v0)
                ->orWhere(fn (Builder $q) => $q->where($col($c0), $v0)->where($col($c1), '>', $v1))
                ->orWhere(fn (Builder $q) => $q->where($col($c0), $v0)->where($col($c1), $v1)->where($col($c2), '>', $v2));
        })->count();

        return $base + [
            'rank' => $better + 1,
            'wins' => $stat->wins,
            'win_rate' => (float) $stat->win_rate,
        ];
    }

    private function eligible(string $sort): Builder
    {
        return UserGameStatistic::query()
            ->select('user_game_statistics.*')
            ->join('users', 'users.id', '=', 'user_game_statistics.user_id')
            ->where('users.is_active', true)
            ->where('users.role', 'user')
            ->where('user_game_statistics.total_matches', '>=', $this->minMatches($sort));
    }
}