<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Waiting = 'waiting';
    case Ready = 'ready';
    case Playing = 'playing';
    case Finished = 'finished';
    case Cancelled = 'cancelled';

    public function isOpen(): bool
    {
        return in_array($this, [self::Waiting, self::Ready], true);
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Waiting, self::Ready, self::Playing], true);
    }
}