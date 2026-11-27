<?php

namespace App\Http\Controllers\Api\Game;

use App\Enums\PlayerSide;
use App\Http\Controllers\Controller;
use App\Models\GameRoom;
use App\Services\GamePresenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GamePresenceController extends Controller
{
    public function heartbeat(Request $request, GameRoom $room, GamePresenceService $presence): JsonResponse
    {
        Gate::authorize('view', $room);

        $room = $presence->beat($request->user(), $room);

        return response()->json(['data' => [
            'status' => $room->status->value,
            'players' => $room->players
                ->sortBy(fn ($p) => $p->side === PlayerSide::Left ? 0 : 1)
                ->values()
                ->map(fn ($p) => ['user_id' => $p->user_id, 'is_connected' => (bool) $p->is_connected])
                ->all(),
            'heartbeat_seconds' => (int) config('broseven.presence.heartbeat_seconds'),
            'forfeit_after' => (int) config('broseven.presence.forfeit_after'),
            'idle_room_after' => (int) config('broseven.presence.idle_room_after'),
        ]]);
    }
}