<?php

namespace App\Domain;

use App\Enums\TaskStatus;
use App\Models\LedgerEntry;
use App\Models\Task;
use Illuminate\Support\Facades\DB;

/** Completion (honor system), same-day undo, and parent Corrections. All Ledger changes are new entries. */
class TaskOutcomes
{
    public function __construct(private HouseholdClock $clock, private KidPublisher $publisher) {}

    public function complete(Task $task): bool
    {
        $changed = DB::transaction(function () use ($task) {
            $task->refresh();
            if ($task->status !== TaskStatus::Open) {
                return false;
            }
            $task->update(['status' => TaskStatus::Completed, 'completed_at' => $this->clock->now()]);
            $this->post($task, $task->chore->points, 'task_completed');

            return true;
        });

        return $this->published($task, $changed);
    }

    /** Same-day undo by the kid. Only allowed on the household date the Task belongs to. */
    public function uncomplete(Task $task): bool
    {
        $changed = DB::transaction(function () use ($task) {
            $task->refresh();
            if ($task->status !== TaskStatus::Completed || ! $task->household_date->eq($this->clock->today())) {
                return false;
            }
            $task->update(['status' => TaskStatus::Open, 'completed_at' => null]);
            $this->post($task, -$task->chore->points, 'task_uncompleted');

            return true;
        });

        return $this->published($task, $changed);
    }

    /** Parent Correction: flip Completed <-> Missed after the fact via compensating entries. */
    public function correct(Task $task, TaskStatus $to, ?string $note = null): bool
    {
        $changed = DB::transaction(function () use ($task, $to, $note) {
            $task->refresh();
            $from = $task->status;
            if ($from === $to || $to === TaskStatus::Open) {
                return false;
            }
            $points = $task->chore->points;
            $penalty = $task->chore->missed_penalty;

            // Reverse what $from earned, then apply what $to earns.
            $delta = match ($from) {
                TaskStatus::Completed => -$points,
                TaskStatus::Missed => $penalty,
                TaskStatus::Open => 0,
            } + match ($to) {
                TaskStatus::Completed => $points,
                TaskStatus::Missed => -$penalty,
            };

            $task->update([
                'status' => $to,
                'completed_at' => $to === TaskStatus::Completed ? $this->clock->now() : null,
            ]);
            if ($delta !== 0) {
                $this->post($task, $delta, 'correction', $note ?? "{$from->value} → {$to->value}");
            }

            return true;
        });

        return $this->published($task, $changed);
    }

    private function post(Task $task, int $points, string $reason, ?string $note = null): void
    {
        LedgerEntry::create([
            'kid_id' => $task->kid_id, 'task_id' => $task->id,
            'points' => $points, 'reason' => $reason, 'note' => $note,
        ]);
    }

    private function published(Task $task, bool $changed): bool
    {
        if ($changed) {
            $this->publisher->publishKid($task->kid);
        }

        return $changed;
    }
}
