<?php

namespace App\Services;

use App\Enums\MathOperation;
use App\Models\GameMatch;
use App\Models\GameQuestion;
use Carbon\CarbonInterface;

class GameQuestionService
{
    public function __construct(private readonly MathGameService $math)
    {
    }

    public function current(GameMatch $match): ?GameQuestion
    {
        return $match->questions()->where('number', $match->question_count)->first();
    }

    public function issue(GameMatch $match, CarbonInterface $issuedAt): GameQuestion
    {
        $previous = $this->current($match);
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

        $number = $match->question_count + 1;

        $question = $match->questions()->create([
            'number' => $number,
            'operation' => $operation,
            'operand_a' => $problem['a'],
            'operand_b' => $problem['b'],
            'correct_answer' => $problem['answer'],
            'issued_at' => $issuedAt,
            'expires_at' => $issuedAt->copy()->addSeconds($match->question_time_limit),
        ]);

        $match->update(['question_count' => $number]);

        return $question;
    }

    public function close(GameQuestion $question, ?int $answeredBy, CarbonInterface $at): void
    {
        $question->update(['closed_at' => $at, 'answered_by' => $answeredBy]);
    }
}