<?php

namespace App\Domain;

use App\Enums\LedgerReason;
use App\Enums\TaskStatus;
use App\Models\Heartbeat;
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

            $kidIds = $this->closeMissed($instant, $now, penalise: ! $late);
            $kidIds = [...$kidIds, ...$this->awardPerfectDays($date->subDay())];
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
     * @return list<int> the Kids whose Tasks closed
     */
    private function closeMissed(CarbonImmutable $instant, CarbonImmutable $now, bool $penalise): array
    {
        $kidIds = [];

        Task::query()
            ->with('kid')
            ->where('status', TaskStatus::Open)
            ->where('due_at', '<=', $instant)
            ->each(function (Task $task) use ($now, $penalise, &$kidIds) {
                $task->update(['status' => TaskStatus::Missed, 'missed_at' => $now]);

                if ($penalise && $task->missed_penalty > 0) {
                    $this->ledger->post($task->kid, LedgerReason::MissedPenalty, -$task->missed_penalty, taskId: $task->id);
                }

                $kidIds[] = $task->kid_id;
            });

        return $kidIds;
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
     * Awards Perfect Day Bonuses for the date that just ended (ticket 11).
     *
     * @return list<int> the Kids awarded
     */
    private function awardPerfectDays(CarbonImmutable $endedDate): array
    {
        return [];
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
