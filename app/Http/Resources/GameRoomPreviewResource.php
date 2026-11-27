<?php

namespace App\Http\Resources;

use App\Models\GameRoom;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\GameRoom */
class GameRoomPreviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'code' => $this->code,
            'status' => $this->status->value,
            'joinable' => $this->status->isOpen() && $this->players->count() < GameRoom::MAX_PLAYERS,
            'host_name' => $this->host->name,
            'players_count' => $this->players->count(),
            'settings' => [
                'level' => $this->level,
                'operations' => $this->operations,
                'question_time_limit' => $this->question_time_limit,
                'question_mode' => $this->question_mode->value,
                'wrong_answer_penalty' => $this->wrong_answer_penalty,
            ],
        ];
    }
}