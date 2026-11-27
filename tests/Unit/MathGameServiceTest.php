<?php

namespace Tests\Unit;

use App\Enums\MathOperation;
use App\Services\MathGameService;
use PHPUnit\Framework\TestCase;

class MathGameServiceTest extends TestCase
{
    public function test_problems_follow_level_and_operation_rules(): void
    {
        $math = new MathGameService();

        foreach ([5, 10, 20, 50, 100] as $level) {
            for ($i = 0; $i < 200; $i++) {
                foreach (MathOperation::cases() as $operation) {
                    $p = $math->generate($operation, $level);

                    $this->assertGreaterThanOrEqual(1, $p['a']);
                    $this->assertLessThanOrEqual($level, $p['a']);
                    $this->assertGreaterThanOrEqual(1, $p['b']);
                    $this->assertLessThanOrEqual($level, $p['b']);

                    match ($operation) {
                        MathOperation::Multiplication => $this->assertSame($p['a'] * $p['b'], $p['answer']),
                        MathOperation::Addition => $this->assertSame($p['a'] + $p['b'], $p['answer']),
                        MathOperation::Subtraction => $this->assertTrue($p['a'] >= $p['b'] && $p['answer'] === $p['a'] - $p['b'] && $p['answer'] >= 0),
                        MathOperation::Division => $this->assertTrue($p['b'] >= 2 && $p['a'] % $p['b'] === 0 && $p['answer'] === intdiv($p['a'], $p['b'])),
                    };
                }
            }
        }
    }
}