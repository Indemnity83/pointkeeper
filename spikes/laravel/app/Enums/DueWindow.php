<?php

namespace App\Enums;

enum DueWindow: string
{
    case SameDay = 'same_day';
    case UntilNext = 'until_next';
}
