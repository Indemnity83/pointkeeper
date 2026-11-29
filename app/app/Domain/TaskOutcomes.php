<?php

namespace App\Domain;

use App\Enums\LedgerReason;
use App\Enums\TaskStatus;
use App\Models\HouseholdParent;
use App\Models\Kid;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Completing, un-completing and correcting Tasks (honor system). Every Points
 * change is a new Ledger Entry. Each operation returns the Kid to republish,
 * or null when nothing changed.
 */
class TaskOutcomes
{
    public function __construct(private HouseholdClock $clock, private Ledger $ledger) {}

    /** A kid's tap: open → Completed, earning the Task's Points. */
    public function complete(Task $task): ?Kid
    {
        return DB::transaction(function () use ($task) {
            $task->refresh();

            if ($task->status === TaskStatus::Missed) {
                throw TaskOutcomeRefused::missed($task);
            }

            if ($task->status === TaskStatus::Completed) {
                return null;
            }

            $task->update(['status' => TaskStatus::Completed, 'completed_at' => CarbonImmutable::now()]);
            $this->ledger->post($task->kid, LedgerReason::TaskEarned, $task->points, taskId: $task->id);

            return $task->kid;
        });
    }

    /** A kid's un-tap: Completed → open, allowed only while the Due Window is open. */
    public function uncomplete(Task $task): ?Kid
    {
        return DB::transaction(function () use ($task) {
            $task->refresh();

            if ($task->status !== TaskStatus::Completed) {
                return null;
            }

            if (CarbonImmutable::now()->gte($task->due_at)) {
                throw TaskOutcomeRefused::dueWindowEnded($task);
            }

            $task->update(['status' => TaskStatus::Open, 'completed_at' => null]);
            $this->ledger->post($task->kid, LedgerReason::TaskUncompleted, -$task->points, taskId: $task->id);

            return $task->kid;
        });
    }

    /**
     * A parent's Correction to Completed or Missed. Posts one entry bringing the
     * Task's Ledger total to what the new outcome totals, so a Task whose Missed
     * Penalty was waived for downtime gets back only its Points.
     */
    public function correct(Task $task, TaskStatus $outcome, HouseholdParent $parent, ?string $note = null): ?Kid
    {
        if ($outcome === TaskStatus::Open) {
            throw new InvalidArgumentException('A Correction sets a Task to Completed or Missed.');
        }

        return DB::transaction(function () use ($task, $outcome, $parent, $note) {
            $task->refresh();

            if ($task->status === $outcome) {
                return null;
            }

            $effect = $this->correctionEffect($task, $outcome);

            $task->update([
                'status' => $outcome,
                'completed_at' => $outcome === TaskStatus::Completed ? CarbonImmutable::now() : null,
                'missed_at' => $outcome === TaskStatus::Missed ? CarbonImmutable::now() : null,
            ]);
            $this->ledger->post($task->kid, LedgerReason::Correction, $effect, taskId: $task->id, note: $note, parent: $parent);

            if ($task->household_date->lt($this->clock->today())) {
                $this->recomputePerfectDay($task->kid, $task->household_date);
            }

            return $task->kid;
        });
    }

    /**
     * What a Correction to the outcome would change the Kid's balance by: what
     * the outcome totals on the Ledger less what the Task already has there.
     */
    public function correctionEffect(Task $task, TaskStatus $outcome): int
    {
        $target = $outcome === TaskStatus::Completed ? $task->points : -$task->missed_penalty;

        return $target - (int) $task->ledgerEntries()->sum('points');
    }

    /**
     * Recomputes a past day's Perfect Day for the Kid and posts the
     * difference (ticket 11; a no-op until then).
     */
    private function recomputePerfectDay(Kid $kid, CarbonImmutable $date): void {}
}
