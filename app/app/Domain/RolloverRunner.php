<?php

namespace App\Domain;

use App\Enums\LedgerReason;
use App\Enums\TaskStatus;
use App\Models\Heartbeat;
use App\Models\Kid;
use App\Models\Rollover;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Closes one household date and opens the next. Keyed by date, so running a
 * Rollover twice is a no-op. Downtime counts as a household Day Off: a date
 * the listener was never alive for gets no Tasks, and Tasks closed by a late
 * Rollover are Missed without a Missed Penalty.
 */
class RolloverRunner
{
    /** A Rollover processed more than this long after its instant is late. */
    public const LATE_AFTER_MINUTES = 15;

    public function __construct(
        private HouseholdClock $clock,
        private TaskGenerator $generator,
        private Ledger $ledger,
        private Bounties $bounties,
        private PerfectDays $perfectDays,
    ) {}

    /**
     * Processes every unprocessed household date, in order, from the last
     * processed one through today. First boot (nothing processed yet)
     * processes only today.
     */
    public function catchUp(?CarbonImmutable $now = null): RolloverResult
    {
        $now ??= CarbonImmutable::now();
        $today = $this->clock->dateFor($now);
        $last = Rollover::query()->max('household_date');
        $date = $last ? HouseholdClock::date(substr($last, 0, 10))->addDay() : $today;

        $result = new RolloverResult;

        for (; $date->lte($today); $date = $date->addDay()) {
            $result = $result->merge($this->process($date, $now));
        }

        return $result;
    }

    /** The Rollover that opens the household date. Does nothing if it already ran. */
    public function process(CarbonImmutable $date, ?CarbonImmutable $now = null): RolloverResult
    {
        $now ??= CarbonImmutable::now();

        return DB::transaction(function () use ($date, $now) {
            if (Rollover::query()->whereDate('household_date', $date)->exists()) {
                return new RolloverResult;
            }

            $instant = $this->clock->rolloverInstant($date);
            $late = $now->gt($instant->addMinutes(self::LATE_AFTER_MINUTES));

            $closed = $this->closeMissed($instant, $now, penalise: ! $late);
            $kidIds = array_map(fn (Task $task) => $task->kid_id, $closed);
            $kidIds = [...$kidIds, ...$this->awardPerfectDays($date->subDay(), $closed)];
            $kidIds = [...$kidIds, ...$this->expireBounties($date)];

            if ($this->wasLive($date, $now)) {
                $kidIds = [...$kidIds, ...array_map(fn (Task $task) => $task->kid_id, $this->generator->generate($date))];
            }

            Rollover::create(['household_date' => $date, 'processed_at' => $now]);

            return new RolloverResult([$date->format('Y-m-d')], array_values(array_unique($kidIds)));
        });
    }

    /**
     * Closes every open Task whose Due Window ended by the instant as Missed,
     * posting its Missed Penalty unless told not to.
     *
     * @return list<Task> the Tasks closed
     */
    private function closeMissed(CarbonImmutable $instant, CarbonImmutable $now, bool $penalise): array
    {
        $closed = [];

        Task::query()
            ->with('kid')
            ->where('status', TaskStatus::Open)
            ->where('due_at', '<=', $instant)
            ->each(function (Task $task) use ($now, $penalise, &$closed) {
                $task->update(['status' => TaskStatus::Missed, 'missed_at' => $now]);

                if ($penalise && $task->missed_penalty > 0) {
                    $this->ledger->post($task->kid, LedgerReason::MissedPenalty, -$task->missed_penalty, taskId: $task->id);
                }

                $closed[] = $task;
            });

        return $closed;
    }

    /**
     * A date that has wholly passed without the listener alive was downtime:
     * a household Day Off. Today, or a date the listener saw, is live.
     */
    private function wasLive(CarbonImmutable $date, CarbonImmutable $now): bool
    {
        $end = $this->clock->rolloverInstant($date->addDay());

        return $now->lt($end) || Heartbeat::aliveBetween($this->clock->rolloverInstant($date), $end);
    }

    /**
     * Judges the date that just ended for every Kid with Tasks on it, and any
     * earlier date whose carried until_next Task this Rollover closed.
     *
     * @param  list<Task>  $closed
     * @return list<int> the Kids whose Perfect Day entries changed
     */
    private function awardPerfectDays(CarbonImmutable $endedDate, array $closed): array
    {
        $days = Task::query()->whereDate('household_date', $endedDate)->distinct()->pluck('kid_id')
            ->map(fn (int $kidId) => [$kidId, $endedDate])
            ->concat(array_map(fn (Task $task) => [$task->kid_id, $task->household_date], $closed))
            ->unique(fn (array $day) => $day[0].'@'.$day[1]->format('Y-m-d'));

        $kidIds = [];

        foreach ($days as [$kidId, $date]) {
            if ($this->perfectDays->recompute(Kid::findOrFail($kidId), $date)) {
                $kidIds[] = $kidId;
            }
        }

        return $kidIds;
    }

    /**
     * Expires open Bounties whose last day has ended. An open Bounty belongs
     * to no Kid, so no Kid's state changes.
     *
     * @return list<int> the Kids affected
     */
    private function expireBounties(CarbonImmutable $date): array
    {
        $this->bounties->expireBefore($date);

        return [];
    }
}
