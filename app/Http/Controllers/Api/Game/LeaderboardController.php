<?php

namespace App\Http\Controllers\Api\Game;

use App\Http\Controllers\Controller;
use App\Http\Requests\Game\LeaderboardRequest;
use App\Services\LeaderboardService;
use Illuminate\Http\JsonResponse;

class LeaderboardController extends Controller
{
    public function __invoke(LeaderboardRequest $request, LeaderboardService $leaderboard): JsonResponse
    {
        $user = $request->user();
        $sort = (string) $request->validated('sort', 'wins');
        $limit = (int) $request->validated('limit', 20);

        return response()->json(['data' => $leaderboard->board($sort, $limit, $user) + [
            'me' => $leaderboard->standing($user, $sort),
        ]]);
    }
}