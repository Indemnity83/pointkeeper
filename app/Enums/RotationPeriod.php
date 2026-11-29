<?php

namespace App\Enums;

/** Weeks start Sunday. */
enum RotationPeriod: string
{
    case PerOccurrence = 'per_occurrence';
    case PerWeek = 'per_week';

    public function label(): string
    {
        return match ($this) {
            self::PerOccurrence => 'Each time',
            self::PerWeek => 'Each week',
        };
    }
}
