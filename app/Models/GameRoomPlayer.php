<?php

namespace App\Models;

use App\Enums\PlayerSide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameRoomPlayer extends Model
{
    protected $fillable = [
        'game_room_id',
        'user_id',
        'side',
        'is_ready',
        'is_connected',
        'joined_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'side' => PlayerSide::class,
            'is_ready' => 'boolean',
            'is_connected' => 'boolean',
            'joined_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(GameRoom::class, 'game_room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}