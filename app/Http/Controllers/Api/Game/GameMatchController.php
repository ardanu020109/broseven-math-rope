<?php

namespace App\Http\Controllers\Api\Game;

use App\Http\Controllers\Controller;
use App\Http\Requests\Game\SubmitAnswerRequest;
use App\Models\GameRoom;
use App\Services\GameBroadcaster;
use App\Services\GameMatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GameMatchController extends Controller
{
    public function __construct(
        private readonly GameMatchService $matches,
        private readonly GameBroadcaster $broadcaster,
    ) {
    }

    public function show(Request $request, GameRoom $room): JsonResponse
    {
        Gate::authorize('view', $room);

        return response()->json(['data' => $this->matches->state($request->user(), $room)]);
    }

    public function start(Request $request, GameRoom $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $this->matches->start($request->user(), $room);

        return response()->json([
            'data' => $this->matches->state($request->user(), $room),
            'message' => 'Pertandingan dimulai! Bersiaplah.',
        ]);
    }

    public function answer(SubmitAnswerRequest $request, GameRoom $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $questionId = (int) $request->validated('question_id');

        $payload = $this->matches->submitAnswer(
            $request->user(),
            $room,
            $questionId,
            (int) $request->validated('answer'),
        );

        $this->broadcaster->answered($room, $request->user()->id, $questionId, $payload['result']);

        return response()->json(['data' => $payload['state'], 'result' => $payload['result']]);
    }
}