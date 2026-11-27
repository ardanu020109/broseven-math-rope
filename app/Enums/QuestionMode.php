<?php

namespace App\Enums;

enum QuestionMode: string
{
    case Same = 'same';
    case Different = 'different';

    public function label(): string
    {
        return match ($this) {
            self::Same => 'Soal sama',
            self::Different => 'Soal berbeda',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_map(fn (self $case) => $case->value, self::cases());
    }
}