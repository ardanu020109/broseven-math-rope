<?php

namespace App\Policies;

use App\Models\GameRoom;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GameRoomPolicy
{
    public function view(User $user, GameRoom $room): Response
    {
        return $room->players()->where('user_id', $user->id)->exists()
            ? Response::allow()
            : Response::deny('Anda bukan anggota room ini.');
    }

    public function cancel(User $user, GameRoom $room): Response
    {
        return $room->host_id === $user->id
            ? Response::allow()
            : Response::deny('Hanya pembuat room yang dapat membatalkan room.');
    }
}