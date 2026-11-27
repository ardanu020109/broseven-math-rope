<?php

namespace App\Services;

use App\Enums\MathOperation;

class MathGameService
{
    /**
     * Membuat satu soal dengan SATU operator. Operand selalu berada di 1..level.
     *
     * @return array{a: int, b: int, answer: int}
     */
    public function generate(MathOperation $operation, int $level): array
    {
        $level = max(4, $level);

        switch ($operation) {
            case MathOperation::Multiplication:
                $a = random_int(1, $level);
                $b = random_int(1, $level);

                return ['a' => $a, 'b' => $b, 'answer' => $a * $b];

            case MathOperation::Addition:
                $a = random_int(1, $level);
                $b = random_int(1, $level);

                return ['a' => $a, 'b' => $b, 'answer' => $a + $b];

            case MathOperation::Subtraction:
                $a = random_int(1, $level);
                $b = random_int(1, $level);

                if ($a < $b) {
                    [$a, $b] = [$b, $a];
                }

                return ['a' => $a, 'b' => $b, 'answer' => $a - $b];

            case MathOperation::Division:
                // Bilangan yang dibagi <= level, pembagi >= 2, hasil bilangan bulat >= 2.
                $pairs = [];

                for ($divisor = 2; $divisor * 2 <= $level; $divisor++) {
                    for ($quotient = 2; $divisor * $quotient <= $level; $quotient++) {
                        $pairs[] = [$divisor, $quotient];
                    }
                }

                [$divisor, $quotient] = $pairs[random_int(0, count($pairs) - 1)];

                return ['a' => $divisor * $quotient, 'b' => $divisor, 'answer' => $quotient];
        }
    }
}