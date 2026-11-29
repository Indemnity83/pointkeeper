<?php

namespace App\Enums;

enum DueWindow: string
{
    case SameDay = 'same_day';
    case UntilNext = 'until_next';

    public function label(): string
    {
        return match ($this) {
            self::SameDay => 'The same day',
            self::UntilNext => 'Until the next one',
        };
    }
}
