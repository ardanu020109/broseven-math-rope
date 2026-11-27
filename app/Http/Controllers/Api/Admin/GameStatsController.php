<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\GameStatisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GameStatsController extends Controller
{
    public function __invoke(Request $request, GameStatisticsService $stats): JsonResponse
    {
        $data = $request->validate(['days' => ['nullable', 'integer', 'in:7,14,30']]);

        return response()->json(['data' => $stats->overview((int) ($data['days'] ?? 14))]);
    }
}