<?php

namespace App\Domain;

use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Models\Chore;
use App\Models\Task;
use Carbon\CarbonImmutable;

class TaskGenerator
{
    public function __construct(private HouseholdClock $clock) {}

    /** Materialise Tasks for a household date. Idempotent. Returns the Tasks for that date. */
    public function generateFor(CarbonImmutable $date): array
    {
        $tasks = [];
        foreach (Chore::all() as $chore) {
            if (! $chore->occursOn($date)) {
                continue;
            }
            $dueAt = $this->dueAt($chore, $date);
            foreach ($this->assigneesFor($chore, $date) as $kidId) {
                $tasks[] = Task::firstOrCreate(
                    // Pass the Carbon, not 'Y-m-d': the date cast stores 'Y-m-d 00:00:00' and SQLite compares strings.
                    ['chore_id' => $chore->id, 'kid_id' => $kidId, 'household_date' => $date],
                    ['due_at' => $dueAt, 'status' => 'open'],
                );
            }
        }

        return $tasks;
    }

    /** @return int[] kid ids that get a Task for this Chore on this date */
    public function assigneesFor(Chore $chore, CarbonImmutable $date): array
    {
        $kids = $chore->kidIds();
        if ($chore->assignment_mode === AssignmentMode::Each || $kids === []) {
            return $kids;
        }

        return [$kids[$this->rotationIndex($chore, $date) % count($kids)]];
    }

    /** Who's up is computed from the anchor, never stored. */
    public function rotationIndex(Chore $chore, CarbonImmutable $date): int
    {
        $n = count($chore->kidIds());
        $anchor = $chore->rotation_anchor ?? $chore->starts_on;

        $turns = match ($chore->rotation_period ?? RotationPeriod::PerOccurrence) {
            RotationPeriod::PerWeek => intdiv(
                (int) $this->sundayOf($anchor)->diffInDays($this->sundayOf($date), false), 7
            ),
            RotationPeriod::PerOccurrence => $this->occurrencesBetween($chore, $anchor, $date),
        };

        return (($turns % $n) + $n) % $n;
    }

    public function dueAt(Chore $chore, CarbonImmutable $date): ?CarbonImmutable
    {
        if ($chore->due_window === DueWindow::SameDay) {
            return $this->clock->endOf($date);
        }
        $next = $chore->nextOccurrenceAfter($date);

        return $next ? $this->clock->startOf($next) : null;
    }

    private function sundayOf(CarbonImmutable $d): CarbonImmutable
    {
        return $d->subDays($d->dayOfWeek); // Carbon: 0 = Sunday
    }

    /** Signed count of occurrences in [anchor, date). O(occurrences since anchor) — fine for a household. */
    private function occurrencesBetween(Chore $chore, CarbonImmutable $anchor, CarbonImmutable $date): int
    {
        if ($date->eq($anchor)) {
            return 0;
        }
        [$from, $to, $sign] = $date->gt($anchor) ? [$anchor, $date, 1] : [$date, $anchor, -1];

        return $sign * count($chore->recurrence()->getOccurrencesBetween(
            $from->format('Y-m-d'), $to->subDay()->format('Y-m-d')
        ));
    }
}
