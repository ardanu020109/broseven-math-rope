<?php

namespace App\Models;

use App\Enums\MathOperation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameQuestion extends Model
{
    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = [
        'game_match_id',
        'owner_id',
        'number',
        'operation',
        'operand_a',
        'operand_b',
        'correct_answer',
        'issued_at',
        'expires_at',
        'closed_at',
        'answered_by',
    ];

    /** Jawaban benar tidak boleh ikut ter-serialize ke frontend. */
    protected $hidden = ['correct_answer'];

    protected function casts(): array
    {
        return [
            'owner_id' => 'integer',
            'number' => 'integer',
            'operation' => MathOperation::class,
            'operand_a' => 'integer',
            'operand_b' => 'integer',
            'correct_answer' => 'integer',
            'issued_at' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /** Teks soal untuk frontend, contoh: "12 × 8". */
    public function displayText(): string
    {
        return $this->operand_a.' '.$this->operation->symbol().' '.$this->operand_b;
    }

    public function gameMatch(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'game_match_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(GameAnswer::class, 'game_question_id');
    }

    public function answeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'answered_by');
    }
}