<?php

namespace App\Events;

use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;

abstract class GameRoomEvent implements ShouldBroadcastNow, ShouldRescue
{
    /**
     * @param  array<string, mixed>  $data  Tidak boleh memuat teks soal atau jawaban benar.
     */
    public function __construct(
        public readonly string $roomCode,
        public readonly array $data = [],
    ) {
    }

    /** @return array<int, PresenceChannel> */
    public function broadcastOn(): array
    {
        return [new PresenceChannel('room.'.$this->roomCode)];
    }

    public function broadcastAs(): string
    {
        return class_basename(static::class);
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->data + [
            'room_code' => $this->roomCode,
            'sent_at_ms' => (int) round(microtime(true) * 1000),
        ];
    }
}