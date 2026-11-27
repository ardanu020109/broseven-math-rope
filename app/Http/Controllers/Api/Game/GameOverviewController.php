<?php

namespace App\Http\Controllers\Api\Game;

use App\Http\Controllers\Controller;
use App\Models\UserGameStatistic;
use App\Services\GameRoomService;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameOverviewController extends Controller
{
    public function __invoke(Request $request, GameRoomService $rooms, LeaderboardService $leaderboard): JsonResponse
    {
        $user = $request->user();
        $statistic = UserGameStatistic::firstOrCreate(['user_id' => $user->id]);
        $answers = $statistic->correct_answers + $statistic->wrong_answers;

        return response()->json(['data' => [
            'statistics' => [
                'total_matches' => $statistic->total_matches,
                'wins' => $statistic->wins,
                'losses' => $statistic->losses,
                'win_rate' => (float) $statistic->win_rate,
                'best_win_streak' => $statistic->best_win_streak,
                'correct_answers' => $statistic->correct_answers,
                'wrong_answers' => $statistic->wrong_answers,
                'accuracy' => $answers > 0 ? round($statistic->correct_answers / $answers * 100, 1) : null,
            ],
            'rank' => $leaderboard->standing($user, 'wins')['rank'],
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