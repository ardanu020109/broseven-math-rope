<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameAnswer extends Model
{
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = [
        'game_question_id',
        'game_match_id',
        'user_id',
        'answer',
        'is_correct',
        'response_time_ms',
        'pull_amount',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'answer' => 'integer',
            'is_correct' => 'boolean',
            'response_time_ms' => 'integer',
            'pull_amount' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(GameQuestion::class, 'game_question_id');
    }

    public function gameMatch(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'game_match_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}