<?php

namespace App\Domain;

use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Enums\TaskStatus;
use App\Models\Chore;
use App\Models\Kid;
use App\Models\Task;
use Carbon\CarbonImmutable;

class TaskGenerator
{
    public function __construct(private HouseholdClock $clock, private DaysOff $daysOff) {}

    /**
     * Generates a household date's Tasks from the active Chores. Idempotent.
     *
     * @return list<Task> the Tasks for that date
     */
    public function generate(CarbonImmutable $date): array
    {
        $tasks = [];

        foreach (Chore::active()->with('kids')->get() as $chore) {
            if (! $chore->occursOn($date)) {
                continue;
            }

            foreach ($this->assigneesFor($chore, $date) as $kid) {
                $tasks[] = $this->taskFor($chore, $kid, $date);
            }
        }

        return $tasks;
    }

    /**
     * The Kids who get a Task for this Chore on this date, if it occurs then.
     *
     * @return list<Kid>
     */
    public function assigneesFor(Chore $chore, CarbonImmutable $date): array
    {
        if ($chore->assignment_mode === AssignmentMode::Rotation) {
            $kid = $this->whoIsUp($chore, $date);

            return $kid ? [$kid] : [];
        }

        return $chore->kids->filter(fn (Kid $kid) => $this->isAvailable($kid, $date))->values()->all();
    }

    /**
     * The Kid up on a Rotation Chore for a date: computed from the anchor, never
     * stored. A Kid who isn't available is passed over to the next in line; if
     * none is available, nobody is up.
     */
    public function whoIsUp(Chore $chore, CarbonImmutable $date): ?Kid
    {
        $kids = $chore->kids->values();
        $count = $kids->count();

        if ($count === 0) {
            return null;
        }

        $turn = $this->turnsSinceAnchor($chore, $date);

        for ($offset = 0; $offset < $count; $offset++) {
            $kid = $kids[((($turn + $offset) % $count) + $count) % $count];

            if ($this->isAvailable($kid, $date)) {
                return $kid;
            }
        }

        return null;
    }

    /**
     * Who's up on a Rotation Chore for its next turns from a date: per_week, this
     * week (from the date) and the Sundays after it; per_occurrence, its next
     * occurrences on or after the date.
     *
     * @return list<array{date: CarbonImmutable, kid: ?Kid}>
     */
    public function upcomingTurns(Chore $chore, CarbonImmutable $from, int $turns): array
    {
        $dates = match ($chore->rotation_period ?? RotationPeriod::PerOccurrence) {
            RotationPeriod::PerWeek => array_map(
                fn (int $week) => $week === 0 ? $from : $this->sundayOf($from)->addWeeks($week),
                range(0, $turns - 1),
            ),
            RotationPeriod::PerOccurrence => array_map(
                fn ($date) => HouseholdClock::date($date->format('Y-m-d')),
                $chore->recurrence()->getOccurrencesAfter($from->format('Y-m-d'), true, $turns),
            ),
        };

        return array_map(fn (CarbonImmutable $date) => ['date' => $date, 'kid' => $this->whoIsUp($chore, $date)], $dates);
    }

    /**
     * Whether a Kid can be given a Task on a date: not archived and not on a Day Off.
     */
    protected function isAvailable(Kid $kid, CarbonImmutable $date): bool
    {
        return $kid->archived_at === null && ! $this->daysOff->isOff($kid, $date);
    }

    /** Signed number of turns taken between the anchor and the date. */
    private function turnsSinceAnchor(Chore $chore, CarbonImmutable $date): int
    {
        $anchor = $chore->rotation_anchor ?? $chore->starts_on;

        return match ($chore->rotation_period ?? RotationPeriod::PerOccurrence) {
            RotationPeriod::PerWeek => intdiv((int) $this->sundayOf($anchor)->diffInDays($this->sundayOf($date), false), 7),
            RotationPeriod::PerOccurrence => $this->occurrencesBetween($chore, $anchor, $date),
        };
    }

    /**
     * Occurrences in [anchor, date), negative when the date is before the anchor,
     * so a day the Chore doesn't occur consumes no turn.
     */
    private function occurrencesBetween(Chore $chore, CarbonImmutable $anchor, CarbonImmutable $date): int
    {
        if ($date->eq($anchor)) {
            return 0;
        }

        [$from, $to, $sign] = $date->gt($anchor) ? [$anchor, $date, 1] : [$date, $anchor, -1];

        return $sign * count($chore->recurrence()->getOccurrencesBetween(
            $from->format('Y-m-d'), $to->subDay()->format('Y-m-d'),
        ));
    }

    /**
     * A same_day Task is due when its date ends; an until_next Task when the date
     * of the Chore's next occurrence begins (or, with none left, when its own ends).
     */
    private function dueAt(Chore $chore, CarbonImmutable $date): CarbonImmutable
    {
        $next = $chore->due_window === DueWindow::UntilNext ? $chore->nextOccurrenceAfter($date) : null;

        return $this->clock->rolloverInstant($next ?? $date->addDay());
    }

    private function sundayOf(CarbonImmutable $date): CarbonImmutable
    {
        return $date->subDays($date->dayOfWeek); // Carbon: 0 is Sunday
    }

    /** The unique index refuses a duplicate, so a Task that already exists is returned as it is. */
    private function taskFor(Chore $chore, Kid $kid, CarbonImmutable $date): Task
    {
        return Task::createOrFirst(
            ['chore_id' => $chore->id, 'kid_id' => $kid->id, 'household_date' => $date],
            [
                'points' => $chore->points,
                'missed_penalty' => $chore->missed_penalty,
                'status' => TaskStatus::Open,
                'due_at' => $this->dueAt($chore, $date),
            ],
        );
    }
}
