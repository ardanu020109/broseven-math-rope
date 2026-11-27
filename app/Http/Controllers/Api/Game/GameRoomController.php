<?php

namespace App\Http\Controllers\Api\Game;

use App\Http\Controllers\Controller;
use App\Http\Requests\Game\GameSettingsRequest;
use App\Http\Requests\Game\RoomCodeRequest;
use App\Http\Resources\GameRoomPreviewResource;
use App\Http\Resources\GameRoomResource;
use App\Models\GameRoom;
use App\Services\GameBroadcaster;
use App\Services\GameRoomService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class GameRoomController extends Controller
{
    public function __construct(
        private readonly GameRoomService $rooms,
        private readonly GameBroadcaster $broadcaster,
    ) {
    }

    public function store(GameSettingsRequest $request): JsonResponse
    {
        $room = $this->rooms->create($request->user(), $request->validated());

        return $this->respond($room, 'Room berhasil dibuat. Bagikan kodenya ke temanmu!', 201);
    }

    public function lookup(RoomCodeRequest $request): GameRoomPreviewResource
    {
        return new GameRoomPreviewResource($this->rooms->find($request->validated('code')));
    }

    public function join(RoomCodeRequest $request): JsonResponse
    {
        $user = $request->user();
        $room = $this->rooms->join($user, $request->validated('code'));

        $player = $room->players()->where('user_id', $user->id)->first();

        if ($player) {
            $this->broadcaster->playerJoined($room, $player);
        }

        return $this->respond($room, 'Berhasil bergabung ke room.');
    }

    public function show(GameRoom $room): JsonResponse
    {
        Gate::authorize('view', $room);

        return $this->respond($room, '');
    }

    public function ready(Request $request, GameRoom $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $data = $request->validate(['ready' => ['required', 'boolean']]);
        $room = $this->rooms->setReady($request->user(), $room, (bool) $data['ready']);

        $this->broadcaster->ready($room, $request->user()->id, (bool) $data['ready']);

        return $this->respond($room, $data['ready'] ? 'Kamu siap!' : 'Status siap dibatalkan.');
    }

    public function leave(Request $request, GameRoom $room): JsonResponse
    {
        Gate::authorize('view', $room);

        $this->rooms->leave($request->user(), $room);
        $this->broadcaster->roomUpdated($room->refresh(), 'left');

        return response()->json(['message' => 'Kamu telah keluar dari room.']);
    }

    public function cancel(Request $request, GameRoom $room): JsonResponse
    {
        Gate::authorize('cancel', $room);

        $this->rooms->cancel($request->user(), $room);
        $this->broadcaster->roomUpdated($room->refresh(), 'cancelled');

        return response()->json(['message' => 'Room dibatalkan.']);
    }

    private function respond(GameRoom $room, string $message, int $status = 200): JsonResponse
    {
        return (new GameRoomResource($room->load('players.user')))
            ->additional(['message' => $message])
            ->response()
            ->setStatusCode($status);
    }
}