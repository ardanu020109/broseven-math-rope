<?php

namespace App\Services;

use App\Enums\MathOperation;
use App\Enums\QuestionMode;
use App\Models\GameMatch;
use App\Models\GameQuestion;
use Carbon\CarbonInterface;

class GameQuestionService
{
    public function __construct(private readonly MathGameService $math)
    {
    }

    /** 0 = soal bersama (mode sama), selain itu id pemain (mode berbeda). */
    public function ownerKey(GameMatch $match, ?int $userId): int
    {
        return $match->question_mode === QuestionMode::Different ? (int) $userId : 0;
    }

    public function current(GameMatch $match, int $ownerId = 0): ?GameQuestion
    {
        return $match->questions()
            ->where('owner_id', $ownerId)
            ->orderByDesc('number')
            ->first();
    }

    public function issue(GameMatch $match, CarbonInterface $issuedAt, int $ownerId = 0): GameQuestion
    {
        $previous = $this->current($match, $ownerId);
        $operations = $match->operations;

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $operation = MathOperation::from($operations[random_int(0, count($operations) - 1)]);
            $problem = $this->math->generate($operation, $match->level);

            $sameAsPrevious = $previous
                && $previous->operation === $operation
                && $previous->operand_a === $problem['a']
                && $previous->operand_b === $problem['b'];

            if (! $sameAsPrevious) {
                break;
            }
        }

        $question = $match->questions()->create([
            'owner_id' => $ownerId,
            'number' => ($previous?->number ?? 0) + 1,
            'operation' => $operation,
            'operand_a' => $problem['a'],
            'operand_b' => $problem['b'],
            'correct_answer' => $problem['answer'],
            'issued_at' => $issuedAt,
            'expires_at' => $issuedAt->copy()->addSeconds($match->question_time_limit),
        ]);

        $match->increment('question_count');

        app(GameBroadcaster::class)->questionGenerated($match, $question);

        return $question;
    }

    public function close(GameQuestion $question, ?int $answeredBy, CarbonInterface $at): void
    {
        $question->update(['closed_at' => $at, 'answered_by' => $answeredBy]);
    }
}