<?php

namespace App\Broadcasting;

use App\Models\GameRoom;
use App\Models\User;

class RoomChannel
{
    /**
     * Hanya pemain aktif yang menjadi anggota room (bukan Super Admin) yang boleh bergabung.
     *
     * @return array<string, mixed>|false
     */
    public function join(User $user, string $code): array|false
    {
        if (! $user->isActive() || $user->isSuperAdmin()) {
            return false;
        }

        $player = GameRoom::query()
            ->where('code', strtoupper($code))
            ->first()
            ?->players()
            ->where('user_id', $user->id)
            ->first();

        if (! $player) {
            return false;
        }

        return ['id' => $user->id, 'name' => $user->name, 'side' => $player->side->value];
    }
}