<?php

namespace App\Enums;

/** Weeks start Sunday. */
enum RotationPeriod: string
{
    case PerOccurrence = 'per_occurrence';
    case PerWeek = 'per_week';
}
