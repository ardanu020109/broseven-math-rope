<?php

namespace App\Services;

use App\Models\GameMatch;
use App\Models\GameRoom;
use App\Models\User;

class AdminDashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        $from = now()->subDays(6)->startOfDay();

        $matchesByDay = GameMatch::query()
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $usersByDay = User::query()
            ->players()
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $activity = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i)->startOfDay();
            $key = $date->toDateString();

            $activity[] = [
                'date' => $key,
                'label' => $date->translatedFormat('d M'),
                'matches' => (int) ($matchesByDay[$key] ?? 0),
                'new_users' => (int) ($usersByDay[$key] ?? 0),
            ];
        }

        return [
            'users' => [
                'total' => User::query()->players()->count(),
                'active' => User::query()->players()->active()->count(),
                'inactive' => User::query()->players()->inactive()->count(),
            ],
            'rooms' => [
                'total' => GameRoom::query()->count(),
                'open' => GameRoom::query()->open()->count(),
            ],
            'matches' => [
                'total' => GameMatch::query()->count(),
                'playing' => GameMatch::query()->whereIn('status', ['countdown', 'playing'])->count(),
                'finished' => GameMatch::query()->where('status', 'finished')->count(),
            ],
            'activity' => $activity,
        ];
    }
}