<?php

namespace App\Domain;

use App\Enums\TaskStatus;
use App\Models\DayOff;
use App\Models\Kid;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Support\Facades\DB;

/**
 * Days Off: inclusive ranges of household dates on which a Kid, or the whole
 * household, gets no Tasks.
 */
class DaysOff
{
    public function __construct(private HouseholdClock $clock, private Auth $auth) {}

    /**
     * Adds a Day Off for a Kid, or the household when the Kid is null. If it
     * covers today, today's open Tasks for those Kids are removed: they were
     * never earned or missed, so there is no Ledger effect.
     */
    public function add(?Kid $kid, CarbonImmutable $startsOn, CarbonImmutable $endsOn, ?string $note = null): DayOff
    {
        return DB::transaction(function () use ($kid, $startsOn, $endsOn, $note) {
            $dayOff = DayOff::create([
                'kid_id' => $kid?->id,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'note' => $note,
                'parent_id' => $this->auth->guard()->id(),
            ]);

            $today = $this->clock->today();

            if ($dayOff->covers($today)) {
                Task::query()
                    ->whereDate('household_date', $today)
                    ->where('status', TaskStatus::Open)
                    ->when($kid, fn ($query) => $query->where('kid_id', $kid->id))
                    ->delete();
            }

            return $dayOff;
        });
    }

    /** Whether the Kid is off on the household date, by their own Day Off or the household's. */
    public function isOff(Kid $kid, CarbonImmutable $date): bool
    {
        return DayOff::applyingTo($kid)->covering($date)->exists();
    }
}
