<?php

namespace App\Http\Resources;

use App\Enums\PlayerSide;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin \App\Models\GameRoom */
class GameRoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewerId = $request->user()?->id;

        $players = $this->players
            ->sortBy(fn ($player) => $player->side === PlayerSide::Left ? 0 : 1)
            ->values();

        $mine = $players->first(fn ($player) => $player->user_id === $viewerId);

        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'is_open' => $this->status->isOpen(),
            'is_host' => $this->host_id === $viewerId,
            'my_side' => $mine?->side->value,
            'settings' => [
                'level' => $this->level,
                'operations' => $this->operations,
                'win_position' => $this->win_position,
                'question_time_limit' => $this->question_time_limit,
                'question_mode' => $this->question_mode->value,
                'wrong_answer_penalty' => $this->wrong_answer_penalty,
            ],
            'players' => $players->map(fn ($player) => [
                'user_id' => $player->user_id,
                'name' => $player->user->name,
                'username' => $player->user->username,
                'avatar_url' => $player->user->avatar_path
                    ? Storage::disk('public')->url($player->user->avatar_path)
                    : null,
                'side' => $player->side->value,
                'is_ready' => $player->is_ready,
                'is_connected' => $player->is_connected,
            ])->all(),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}