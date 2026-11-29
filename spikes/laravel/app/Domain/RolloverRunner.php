<?php

namespace App\Domain;

use App\Enums\TaskStatus;
use App\Models\LedgerEntry;
use App\Models\Rollover;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RolloverRunner
{
    public function __construct(
        private HouseholdClock $clock,
        private TaskGenerator $generator,
        private KidPublisher $publisher,
    ) {}

    /**
     * Process every Rollover that has not run yet, in date order, up to the current household date.
     * Keyed by date, so re-running is a no-op. Returns the dates processed.
     */
    public function catchUp(?CarbonImmutable $now = null): array
    {
        $today = $this->clock->dateFor($now ?? $this->clock->now());
        $last = Rollover::max('household_date');
        $date = $last ? HouseholdClock::date($last)->addDay() : $today; // first boot: no backfill

        $processed = [];
        for (; $date->lte($today); $date = $date->addDay()) {
            if ($this->process($date)) {
                $processed[] = $date->format('Y-m-d');
            }
        }
        if ($processed) {
            $this->publisher->publishAll();
        }

        return $processed;
    }

    /** The Rollover that opens household date $date. Returns false if it already ran. */
    public function process(CarbonImmutable $date): bool
    {
        return DB::transaction(function () use ($date) {
            if (Rollover::whereDate('household_date', $date)->exists()) {
                return false;
            }
            $start = $this->clock->startOf($date);

            Task::with('chore')
                ->where('status', TaskStatus::Open)
                ->whereNotNull('due_at')
                ->where('due_at', '<=', $start)
                ->each(function (Task $task) {
                    $task->update(['status' => TaskStatus::Missed]);
                    if ($task->chore->missed_penalty > 0) {
                        LedgerEntry::create([
                            'kid_id' => $task->kid_id,
                            'task_id' => $task->id,
                            'points' => -$task->chore->missed_penalty,
                            'reason' => 'missed_penalty',
                        ]);
                    }
                });

            $this->generator->generateFor($date);
            Rollover::create(['household_date' => $date->format('Y-m-d')]);

            return true;
        });
    }
}
