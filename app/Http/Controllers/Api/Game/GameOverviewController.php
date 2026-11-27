<?php

namespace App\Http\Controllers\Api\Game;

use App\Http\Controllers\Controller;
use App\Models\UserGameStatistic;
use App\Services\GameRoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameOverviewController extends Controller
{
    public function __invoke(Request $request, GameRoomService $rooms): JsonResponse
    {
        $user = $request->user();
        $statistic = UserGameStatistic::firstOrCreate(['user_id' => $user->id]);

        return response()->json(['data' => [
            'statistics' => [
                'total_matches' => $statistic->total_matches,
                'wins' => $statistic->wins,
                'losses' => $statistic->losses,
                'win_rate' => (float) $statistic->win_rate,
                'best_win_streak' => $statistic->best_win_streak,
            ],
            'last_settings' => $statistic->last_settings,
            'active_room_code' => $rooms->activeRoomFor($user)?->code,
            'limits' => [
                'min_level' => (int) config('broseven.game.min_level'),
                'max_level' => (int) config('broseven.game.max_level'),
                'default_level' => (int) config('broseven.game.default_level'),
                'presets' => config('broseven.game.level_presets'),
                'min_time' => (int) config('broseven.game.min_time'),
                'max_time' => (int) config('broseven.game.max_time'),
                'default_time' => (int) config('broseven.game.question_time_limit'),
                'time_presets' => config('broseven.game.time_presets'),
                'default_question_mode' => config('broseven.game.default_question_mode'),
            ],
        ]]);
    }
}