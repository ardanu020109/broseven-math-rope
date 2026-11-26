<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGameStatistic extends Model
{
    protected $table = 'user_game_statistics';

    protected $fillable = [
        'user_id',
        'total_matches',
        'wins',
        'losses',
        'win_rate',
        'correct_answers',
        'wrong_answers',
        'current_win_streak',
        'best_win_streak',
        'last_settings',
        'last_played_at',
    ];

    protected function casts(): array
    {
        return [
            'total_matches' => 'integer',
            'wins' => 'integer',
            'losses' => 'integer',
            'win_rate' => 'decimal:2',
            'correct_answers' => 'integer',
            'wrong_answers' => 'integer',
            'current_win_streak' => 'integer',
            'best_win_streak' => 'integer',
            'last_settings' => 'array',
            'last_played_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}