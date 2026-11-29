<?php

namespace App\Domain;

use App\Enums\LedgerReason;
use App\Enums\TaskStatus;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Models\Task;
use Carbon\CarbonImmutable;

/**
 * Judges Perfect Days: a household date on which every one of a Kid's Tasks
 * was Completed earns the Perfect Day Bonus. No Tasks, or a Day Off, is not a
 * Perfect Day. An until_next Task counts on the date it appeared, so a date
 * with a Task still open isn't judged until that Task resolves, and holds no
 * Bonus meanwhile.
 */
class PerfectDays
{
    public function __construct(private Ledger $ledger, private DaysOff $daysOff) {}

    /**
     * Brings the Kid's Perfect Day entries for the date to what the date now
     * earns, posting only the difference. A date with an open Task earns
     * nothing until it resolves. A date that already holds a Bonus
     * and is still perfect keeps the amount it was awarded; a fresh award uses
     * the Bonus in force now.
     *
     * @return bool whether an entry was posted
     */
    public function recompute(Kid $kid, CarbonImmutable $date): bool
    {
        $tasks = Task::query()->notCancelled()->where('kid_id', $kid->id)->whereDate('household_date', $date)->get();

        $held = (int) LedgerEntry::query()
            ->where('kid_id', $kid->id)
            ->where('reason', LedgerReason::PerfectDay)
            ->whereDate('household_date', $date)
            ->sum('points');

        $perfect = $tasks->isNotEmpty()
            && $tasks->every('status', TaskStatus::Completed)
            && ! $this->daysOff->isOff($kid, $date);

        $earned = match (true) {
            ! $perfect => 0,
            $held > 0 => $held,
            default => HouseholdSettings::current()->perfect_day_bonus,
        };

        if ($earned === $held) {
            return false;
        }

        $this->ledger->post($kid, LedgerReason::PerfectDay, $earned - $held, householdDate: $date);

        return true;
    }
}
