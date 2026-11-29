<?php

namespace App\Enums;

enum LedgerReason: string
{
    case TaskEarned = 'task_earned';
    case TaskUncompleted = 'task_uncompleted';
    case MissedPenalty = 'missed_penalty';
    case Correction = 'correction';
    case PerfectDay = 'perfect_day';
    case Bonus = 'bonus';
    case Bounty = 'bounty';
    case CashOut = 'cash_out';
    case Adjustment = 'adjustment';
}
