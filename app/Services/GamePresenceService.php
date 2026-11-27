<?php

namespace App\Services;

use App\Enums\RoomStatus;
use App\Models\GameRoom;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class GamePresenceService
{
    public function __construct(
        private readonly GameRoomService $rooms,
        private readonly GameBroadcaster $broadcaster,
    ) {
    }

    /**
     * Mencatat kehadiran pemain, lalu menilai pemain lawan berdasarkan jam server.
     */
    public function beat(User $user, GameRoom $room): GameRoom
    {
        $me = $room->players()->where('user_id', $user->id)->first();

        if ($me) {
            $wasOffline = ! $me->is_connected;
            $me->update(['is_connected' => true, 'last_seen_at' => now()]);

            if ($wasOffline) {
                $this->broadcaster->reconnected($room, $user->id);
            }
        }

        $this->sweep($user, $room);

        return GameRoom::query()->with('players.user')->findOrFail($room->id);
    }

    private function sweep(User $sender, GameRoom $room): void
    {
        $disconnectAfter = (int) config('broseven.presence.disconnect_after', 10);
        $forfeitAfter = (int) config('broseven.presence.forfeit_after', 30);
        $idleAfter = (int) config('broseven.presence.idle_room_after', 60);

        DB::transaction(function () use ($sender, $room, $disconnectAfter, $forfeitAfter, $idleAfter) {
            $room = GameRoom::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();

            if (! $room->status->isActive()) {
                return;
            }

            $limit = $room->status === RoomStatus::Playing ? $forfeitAfter : $idleAfter;
            $now = now();

            $others = $room->players()->with('user')->where('user_id', '!=', $sender->id)->get();

            foreach ($others as $player) {
                $seen = $player->last_seen_at ?? $player->joined_at ?? $player->created_at;
                $age = max(0, (int) $seen->diffInSeconds($now));

                if ($age >= $limit) {
                    // Saat bermain: dianggap menyerah. Room tunggu: tamu dikeluarkan / room dibatalkan.
                    $this->rooms->leave($player->user, $room);
                    $this->broadcaster->roomUpdated($room->refresh(), 'timeout');

                    continue;
                }

                if ($age >= $disconnectAfter && $player->is_connected) {
                    $player->update(['is_connected' => false]);
                    $this->broadcaster->disconnected($room, $player->user_id);
                }
            }
        });
    }
}