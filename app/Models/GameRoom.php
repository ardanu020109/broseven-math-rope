<?php

namespace App\Models;

use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GameRoom extends Model
{
    public const MAX_PLAYERS = 2;

    protected $fillable = [
        'code',
        'host_id',
        'status',
        'level',
        'operations',
        'win_position',
        'question_time_limit',
        'wrong_answer_penalty',
        'started_at',
        'finished_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class,
            'level' => 'integer',
            'operations' => 'array',
            'win_position' => 'integer',
            'question_time_limit' => 'integer',
            'wrong_answer_penalty' => 'boolean',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * Kode room acak 6 karakter tanpa karakter yang mudah tertukar (0/O, 1/I).
     */
    public static function generateCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $length = (int) config('broseven.game.room_code_length', 6);

        do {
            $code = '';

            for ($i = 0; $i < $length; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            RoomStatus::Waiting->value,
            RoomStatus::Ready->value,
        ]);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            RoomStatus::Waiting->value,
            RoomStatus::Ready->value,
            RoomStatus::Playing->value,
        ]);
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(GameRoomPlayer::class, 'game_room_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class, 'game_room_id');
    }

    public function currentMatch(): HasOne
    {
        return $this->hasOne(GameMatch::class, 'game_room_id')->latestOfMany();
    }

    public function questions(): HasManyThrough
    {
        return $this->hasManyThrough(
            GameQuestion::class,
            GameMatch::class,
            'game_room_id',
            'game_match_id'
        );
    }
}