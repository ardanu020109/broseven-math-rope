<?php

namespace App\Enums;

enum PlayerSide: string
{
    case Left = 'left';
    case Right = 'right';

    public function opposite(): self
    {
        return $this === self::Left ? self::Right : self::Left;
    }

    /** Arah tarikan pada posisi tali: kiri negatif, kanan positif. */
    public function direction(): int
    {
        return $this === self::Left ? -1 : 1;
    }
}