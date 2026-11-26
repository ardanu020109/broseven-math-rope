<?php

namespace App\Enums;

enum MatchStatus: string
{
    case Countdown = 'countdown';
    case Playing = 'playing';
    case Finished = 'finished';
    case Abandoned = 'abandoned';
}