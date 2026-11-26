<?php

namespace App\Enums;

enum MathOperation: string
{
    case Multiplication = 'multiplication';
    case Addition = 'addition';
    case Subtraction = 'subtraction';
    case Division = 'division';

    public function symbol(): string
    {
        return match ($this) {
            self::Multiplication => '×',
            self::Addition => '+',
            self::Subtraction => '−',
            self::Division => '÷',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Multiplication => 'Perkalian',
            self::Addition => 'Penjumlahan',
            self::Subtraction => 'Pengurangan',
            self::Division => 'Pembagian',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}