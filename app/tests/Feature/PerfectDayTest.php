<?php

use App\Domain\HouseholdClock;
use App\Domain\RolloverRunner;
use App\Domain\TaskOutcomes;
use App\Enums\LedgerReason;
use App\Enums\TaskStatus;
use App\Models\DayOff;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00', 'perfect_day_bonus' => 5]);
    $this->ben = Kid::factory()->create();
    $this->outcomes = app(TaskOutcomes::class);
    $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00', 'America/Los_Angeles'));
});

/** A Task of Ben's on a household date, due at the next date's Rollover (03:00 PST). */
function bensTask(Kid $ben, string $date = '2026-11-28', array $attributes = []): Task
{
    return Task::factory()->create([
        'kid_id' => $ben->id, 'household_date' => $date,
        'due_at' => CarbonImmutable::parse($date.' 03:00', 'America/Los_Angeles')->addDay()->utc(),
        ...$attributes,
    ]);
}

/** Runs the Rollover that opens a household date, at 03:00 household time. */
function rollOverTo(string $date): void
{
    test()->travelTo(CarbonImmutable::parse($date.' 03:00', 'America/Los_Angeles'));
    app(RolloverRunner::class)->process(HouseholdClock::date($date));
}

/** @return list<int> the Points of the Kid's Perfect Day entries, in order */
function perfectDayEntries(Kid $kid): array
{
    return LedgerEntry::query()->where('kid_id', $kid->id)->where('reason', LedgerReason::PerfectDay)
        ->orderBy('id')->pluck('points')->all();
}

it('awards the Perfect Day Bonus at Rollover when every Task of the day was Completed', function () {
    $this->outcomes->complete(bensTask($this->ben));
    $this->outcomes->complete(bensTask($this->ben));

    rollOverTo('2026-11-29');

    expect(perfectDayEntries($this->ben))->toBe([5]);
});

it('awards nothing when one Task of the day was Missed', function () {
    $this->outcomes->complete(bensTask($this->ben));
    bensTask($this->ben);

    rollOverTo('2026-11-29');

    expect(perfectDayEntries($this->ben))->toBe([]);
});

it('awards nothing to a Kid with no Tasks that day', function () {
    rollOverTo('2026-11-29');

    expect(perfectDayEntries($this->ben))->toBe([]);
});

it('awards nothing on a Day Off, even with every Task Completed', function () {
    $this->outcomes->complete(bensTask($this->ben));
    DayOff::factory()->create(['kid_id' => null, 'starts_on' => '2026-11-28', 'ends_on' => '2026-11-28']);

    rollOverTo('2026-11-29');

    expect(perfectDayEntries($this->ben))->toBe([]);
});

it('judges each Kid on their own Tasks', function () {
    $ava = Kid::factory()->create();
    $this->outcomes->complete(bensTask($this->ben));
    bensTask($ava);

    rollOverTo('2026-11-29');

    expect(perfectDayEntries($this->ben))->toBe([5])
        ->and(perfectDayEntries($ava))->toBe([]);
});

it('awards a Perfect Day only once when Rollover runs again', function () {
    $this->outcomes->complete(bensTask($this->ben));

    rollOverTo('2026-11-29');
    app(RolloverRunner::class)->catchUp();

    expect(perfectDayEntries($this->ben))->toBe([5]);
});

it('revokes a Perfect Day when a Correction misses one of its Tasks, and re-awards it when corrected back', function () {
    $parent = HouseholdParent::factory()->create();
    $task = bensTask($this->ben);
    $this->outcomes->complete($task);
    rollOverTo('2026-11-29');

    $this->outcomes->correct($task, TaskStatus::Missed, $parent);
    expect(perfectDayEntries($this->ben))->toBe([5, -5]);

    $this->outcomes->correct($task, TaskStatus::Completed, $parent);
    expect(perfectDayEntries($this->ben))->toBe([5, -5, 5]);
});

it('awards a Perfect Day when a Correction completes the day\'s last Missed Task', function () {
    $parent = HouseholdParent::factory()->create();
    $task = bensTask($this->ben);
    rollOverTo('2026-11-29');

    $this->outcomes->correct($task, TaskStatus::Completed, $parent);

    expect(perfectDayEntries($this->ben))->toBe([5]);
});

it('uses the Bonus in force when the day is judged, so changing it later leaves past awards alone', function () {
    $parent = HouseholdParent::factory()->create();
    $task = bensTask($this->ben);
    $this->outcomes->complete($task);
    rollOverTo('2026-11-29');
    HouseholdSettings::current()->update(['perfect_day_bonus' => 10]);

    $this->outcomes->correct($task, TaskStatus::Missed, $parent);
    $this->outcomes->correct($task, TaskStatus::Completed, $parent);

    expect(perfectDayEntries($this->ben))->toBe([5, -5, 10]);
});

it('waits to judge a day until its carried until_next Task resolves', function () {
    $this->outcomes->complete(bensTask($this->ben));
    $carried = bensTask($this->ben, attributes: ['due_at' => CarbonImmutable::parse('2026-12-01 03:00', 'America/Los_Angeles')->utc()]);

    rollOverTo('2026-11-29');
    expect(perfectDayEntries($this->ben))->toBe([]);

    $this->outcomes->complete($carried);
    expect(perfectDayEntries($this->ben))->toBe([5]);

    rollOverTo('2026-11-30');
    expect(perfectDayEntries($this->ben))->toBe([5]);
});

it('holds no Perfect Day while a carried until_next Task is un-completed', function () {
    $carried = bensTask($this->ben, attributes: ['due_at' => CarbonImmutable::parse('2026-12-01 03:00', 'America/Los_Angeles')->utc()]);
    rollOverTo('2026-11-29');
    $this->outcomes->complete($carried);

    $this->outcomes->uncomplete($carried);
    expect(perfectDayEntries($this->ben))->toBe([5, -5]);

    $this->outcomes->complete($carried);
    expect(perfectDayEntries($this->ben))->toBe([5, -5, 5]);
});

it('awards nothing for a day whose carried until_next Task closes Missed', function () {
    $this->outcomes->complete(bensTask($this->ben));
    bensTask($this->ben, attributes: ['due_at' => CarbonImmutable::parse('2026-11-30 03:00', 'America/Los_Angeles')->utc()]);

    rollOverTo('2026-11-29');
    rollOverTo('2026-11-30');

    expect(perfectDayEntries($this->ben))->toBe([]);
});
