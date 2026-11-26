<?php

namespace App\Models;

use App\Enums\PlayerSide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameMatchPlayer extends Model
{
    protected $table = 'game_match_players';

    protected $fillable = [
        'game_match_id',
        'user_id',
        'side',
        'score',
        'correct_answers',
        'wrong_answers',
        'total_response_ms',
        'is_winner',
        'left_early',
    ];

    protected function casts(): array
    {
        return [
            'side' => PlayerSide::class,
            'score' => 'integer',
            'correct_answers' => 'integer',
            'wrong_answers' => 'integer',
            'total_response_ms' => 'integer',
            'is_winner' => 'boolean',
            'left_early' => 'boolean',
        ];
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