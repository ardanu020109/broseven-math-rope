<?php

namespace App\Models;

use App\Enums\MatchStatus;
use App\Enums\PlayerSide;
use App\Enums\QuestionMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameMatch extends Model
{
    protected $table = 'game_matches';

    protected $fillable = [
        'game_room_id',
        'status',
        'level',
        'operations',
        'win_position',
        'question_time_limit',
        'question_mode',
        'wrong_answer_penalty',
        'rope_position',
        'question_count',
        'winner_id',
        'winner_side',
        'countdown_ends_at',
        'started_at',
        'finished_at',
        'duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'status' => MatchStatus::class,
            'level' => 'integer',
            'operations' => 'array',
            'win_position' => 'integer',
            'question_time_limit' => 'integer',
            'question_mode' => QuestionMode::class,
            'wrong_answer_penalty' => 'boolean',
            'rope_position' => 'integer',
            'question_count' => 'integer',
            'winner_side' => PlayerSide::class,
            'countdown_ends_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'duration_seconds' => 'integer',
        ];
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [MatchStatus::Finished, MatchStatus::Abandoned], true);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(GameRoom::class, 'game_room_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'winner_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(GameMatchPlayer::class, 'game_match_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(GameQuestion::class, 'game_match_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(GameAnswer::class, 'game_match_id');
    }
}