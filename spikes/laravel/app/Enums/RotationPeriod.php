<?php

namespace App\Enums;

enum RotationPeriod: string
{
    case PerOccurrence = 'per_occurrence';
    case PerWeek = 'per_week';
}
