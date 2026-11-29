<?php

namespace App\Domain;

use App\Enums\TaskStatus;
use App\Models\DayOff;
use App\Models\Kid;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Factory as Auth;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
     * never earned or missed, so there is no Ledger effect. One with Ledger
     * Entries (a tap and an un-tap) is Cancelled instead of deleted, because
     * the Ledger is append-only and its entries keep pointing at it.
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

            if ($dayOff->covers($this->clock->today())) {
                $this->openTasksToday($kid)->whereDoesntHave('ledgerEntries')->delete();
                $this->openTasksToday($kid)->update(['status' => TaskStatus::Cancelled]);
            }

            return $dayOff;
        });
    }

    /**
     * The open Tasks for today a new Day Off for the Kid (or the household)
     * over these dates would remove: none unless it covers today.
     *
     * @return Collection<int, Task>
     */
    public function tasksRemovedBy(?Kid $kid, CarbonImmutable $startsOn, CarbonImmutable $endsOn): Collection
    {
        if (! $this->clock->today()->betweenIncluded($startsOn, $endsOn)) {
            return new Collection;
        }

        return $this->openTasksToday($kid)->get();
    }

    /**
     * Removes what is left of a Day Off after today: an upcoming one is
     * deleted, a current one ends today. Today stays off, since its open
     * Tasks were removed when the Day Off was added.
     *
     * @throws DayOffIsPast when nothing of it is left after today
     */
    public function remove(DayOff $dayOff): void
    {
        $today = $this->clock->today();

        if (! $dayOff->isRemovableOn($today)) {
            throw DayOffIsPast::for($dayOff);
        }

        $dayOff->starts_on->greaterThan($today)
            ? $dayOff->delete()
            : $dayOff->update(['ends_on' => $today]);
    }

    /**
     * Today's open Tasks for the Kid, or every Kid when it is null.
     *
     * @return Builder<Task>
     */
    private function openTasksToday(?Kid $kid): Builder
    {
        return Task::query()
            ->whereDate('household_date', $this->clock->today())
            ->where('status', TaskStatus::Open)
            ->when($kid, fn (Builder $query) => $query->where('kid_id', $kid->id));
    }

    /** Whether the Kid is off on the household date, by their own Day Off or the household's. */
    public function isOff(Kid $kid, CarbonImmutable $date): bool
    {
        return DayOff::applyingTo($kid)->covering($date)->exists();
    }
}
