<?php

use App\Domain\HouseholdClock;
use App\Domain\RolloverResult;
use App\Domain\RolloverRunner;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Enums\TaskStatus;
use App\Models\Chore;
use App\Models\Heartbeat;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Models\Rollover;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    [$this->ava, $this->ben] = Kid::factory()->count(2)->create()->all();
    $this->runner = app(RolloverRunner::class);
});

/** Travels to a wall-clock time in the household timezone. */
function travelToHousehold(string $local): CarbonImmutable
{
    $now = CarbonImmutable::parse($local, 'America/Los_Angeles')->utc();
    test()->travelTo($now);

    return $now;
}

/** One listener tick at a household wall-clock time: beat, then catch up. */
function tickAt(string $local): RolloverResult
{
    $now = travelToHousehold($local);
    Heartbeat::beat($now);

    return app(RolloverRunner::class)->catchUp($now);
}

/** Daily, 5 Points, Missed Penalty 2, rotating weekly; Nov 22-28 is Ben's week. */
function feedTheDogs(Kid $ava, Kid $ben): Chore
{
    return Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-01')
        ->create(['name' => 'Feed the dogs', 'points' => 5, 'missed_penalty' => 2])
        ->assignKids([$ava, $ben]);
}

/** Tuesdays, until the next Tuesday, rotating per occurrence; Nov 24 is Ben's turn. */
function takeOutTrash(Kid $ava, Kid $ben): Chore
{
    return Chore::factory()->rotation(RotationPeriod::PerOccurrence, '2026-11-03')
        ->create(['name' => 'Take out trash', 'points' => 3, 'rrule' => 'FREQ=WEEKLY;BYDAY=TU', 'due_window' => DueWindow::UntilNext])
        ->assignKids([$ava, $ben]);
}

it('processes only the current household date on first boot', function () {
    travelToHousehold('2026-11-24 02:00'); // before the Rollover: still Nov 23

    expect($this->runner->catchUp()->dates)->toBe(['2026-11-23']);
});

it('closes an open Task as Missed and posts its Missed Penalty at an on-time Rollover', function () {
    $feed = feedTheDogs($this->ava, $this->ben);
    tickAt('2026-11-23 08:00');

    $result = tickAt('2026-11-24 03:05');

    $task = Task::query()->where('chore_id', $feed->id)->whereDate('household_date', '2026-11-23')->sole();
    expect($task->status)->toBe(TaskStatus::Missed)
        ->and($this->ben->balance())->toBe(-2)
        ->and($result->dates)->toBe(['2026-11-24'])
        ->and($result->kidIds)->toBe([$this->ben->id]);
});

it('treats 3 days down as a household Day Off: no Tasks for the dead days and no Missed Penalty', function () {
    feedTheDogs($this->ava, $this->ben);
    takeOutTrash($this->ava, $this->ben);
    tickAt('2026-11-23 08:00'); // Monday
    expect(Task::count())->toBe(1);

    // Down from Monday morning until Thursday 09:00: Tue and Wed passed unseen.
    $result = tickAt('2026-11-26 09:00');

    expect($result->dates)->toBe(['2026-11-24', '2026-11-25', '2026-11-26'])
        ->and(Task::query()->pluck('household_date')->map->format('Y-m-d')->sort()->values()->all())
        ->toBe(['2026-11-23', '2026-11-26'])
        ->and(Task::query()->whereDate('household_date', '2026-11-23')->sole()->status)->toBe(TaskStatus::Missed)
        ->and(Task::query()->whereDate('household_date', '2026-11-26')->sole()->status)->toBe(TaskStatus::Open)
        ->and(LedgerEntry::count())->toBe(0)
        ->and($this->ben->balance())->toBe(0);
});

it('changes nothing when catch-up runs again', function () {
    feedTheDogs($this->ava, $this->ben);
    tickAt('2026-11-23 08:00');
    tickAt('2026-11-26 09:00');
    $before = [Task::count(), LedgerEntry::count(), Rollover::count(), Task::query()->where('status', TaskStatus::Missed)->count()];

    expect(tickAt('2026-11-26 09:00')->isEmpty())->toBeTrue()
        ->and($this->runner->process(HouseholdClock::date('2026-11-25'))->isEmpty())->toBeTrue()
        ->and([Task::count(), LedgerEntry::count(), Rollover::count(), Task::query()->where('status', TaskStatus::Missed)->count()])
        ->toBe($before);
});

it('generates Tasks for a past date the listener was alive for', function () {
    feedTheDogs($this->ava, $this->ben);
    tickAt('2026-11-23 08:00');
    Heartbeat::beat(travelToHousehold('2026-11-24 10:00')); // alive, but its catch-up never ran

    tickAt('2026-11-25 09:00');

    expect(Task::query()->pluck('household_date')->map->format('Y-m-d')->sort()->values()->all())
        ->toBe(['2026-11-23', '2026-11-24', '2026-11-25']);
});

it('closes until_next Tasks at the next occurrence and hands the turn on', function () {
    $trash = takeOutTrash($this->ava, $this->ben);
    tickAt('2026-11-24 08:00');
    $task = Task::query()->where('chore_id', $trash->id)->sole();
    expect($task->kid_id)->toBe($this->ben->id);

    foreach (['25', '26', '27', '28', '29', '30'] as $day) {
        tickAt("2026-11-{$day} 08:00");
    }
    tickAt('2026-11-30 23:00');
    expect($task->fresh()->status)->toBe(TaskStatus::Open);

    tickAt('2026-12-01 03:00');
    expect($task->fresh()->status)->toBe(TaskStatus::Missed)
        ->and(Task::query()->where('chore_id', $trash->id)->whereDate('household_date', '2026-12-01')->sole()->kid_id)
        ->toBe($this->ava->id)
        ->and(LedgerEntry::where('task_id', $task->id)->count())->toBe(0); // Missed Penalty 0: no entry
});
