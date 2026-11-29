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

    public function label(): string
    {
        return match ($this) {
            self::TaskEarned => 'Chore done',
            self::TaskUncompleted => 'Chore undone',
            self::MissedPenalty => 'Missed Penalty',
            self::Correction => 'Correction',
            self::PerfectDay => 'Perfect Day',
            self::Bonus => 'Bonus',
            self::Bounty => 'Bounty',
            self::CashOut => 'Cash-out',
            self::Adjustment => 'Adjustment',
        };
    }

    /** A Missed Penalty shows red; any other Points owed back is orange. */
    public function isMissed(): bool
    {
        return $this === self::MissedPenalty;
    }
}
