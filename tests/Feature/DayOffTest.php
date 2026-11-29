<?php

use App\Domain\DayOffIsPast;
use App\Domain\DaysOff;
use App\Domain\HouseholdClock;
use App\Domain\TaskGenerator;
use App\Domain\TaskOutcomeRefused;
use App\Domain\TaskOutcomes;
use App\Enums\RotationPeriod;
use App\Enums\TaskStatus;
use App\Models\Chore;
use App\Models\DayOff;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    [$this->ava, $this->ben] = Kid::factory()->count(2)->create()->all();
    $this->generator = app(TaskGenerator::class);
    $this->daysOff = app(DaysOff::class);
});

it('generates no Task for a Kid on a Day Off', function () {
    Chore::factory()->create()->assignKids([$this->ava, $this->ben]);
    DayOff::factory()->for($this->ava)->create(['starts_on' => '2026-11-29', 'ends_on' => '2026-12-01']);

    $tasks = $this->generator->generate(HouseholdClock::date('2026-11-30'));

    expect(collect($tasks)->pluck('kid_id')->all())->toBe([$this->ben->id]);
});

it('hands a Rotation to the next Kid in line on a Day Off without changing whose turn it is on other dates', function () {
    $chore = Chore::factory()->rotation(RotationPeriod::PerOccurrence, '2026-11-30')->create()
        ->assignKids([$this->ava, $this->ben]);
    DayOff::factory()->for($this->ava)->create(['starts_on' => '2026-12-02', 'ends_on' => '2026-12-02']);

    $whoIsUp = fn (string $date) => $this->generator->whoIsUp($chore, HouseholdClock::date($date))?->id;

    expect(array_map($whoIsUp, ['2026-11-30', '2026-12-01', '2026-12-02', '2026-12-03', '2026-12-04']))
        ->toBe([$this->ava->id, $this->ben->id, $this->ben->id, $this->ben->id, $this->ava->id]);
});

it('generates no Task for a Rotation when every Kid on it is off', function () {
    Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-29')->create()->assignKids([$this->ava, $this->ben]);
    DayOff::factory()->for($this->ava)->create();
    DayOff::factory()->for($this->ben)->create();

    expect($this->generator->generate(HouseholdClock::date('2026-11-30')))->toBeEmpty();
});

it('generates nothing on a household Day Off', function () {
    Chore::factory()->create()->assignKids([$this->ava, $this->ben]);
    Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-29')->create()->assignKids([$this->ava, $this->ben]);
    DayOff::factory()->create(['starts_on' => '2026-11-30', 'ends_on' => '2026-11-30']);

    expect($this->generator->generate(HouseholdClock::date('2026-11-30')))->toBeEmpty()
        ->and($this->generator->generate(HouseholdClock::date('2026-12-01')))->toHaveCount(3);
});

it('records a Day Off with its note and the parent who added it', function () {
    $parent = HouseholdParent::factory()->create();
    Auth::setUser($parent);

    $dayOff = $this->daysOff->add($this->ava, HouseholdClock::date('2026-12-24'), HouseholdClock::date('2026-12-26'), 'Grandma\'s');

    expect($dayOff->fresh())
        ->kid_id->toBe($this->ava->id)
        ->note->toBe('Grandma\'s')
        ->parent_id->toBe($parent->id)
        ->and($dayOff->starts_on->toDateString())->toBe('2026-12-24')
        ->and($dayOff->ends_on->toDateString())->toBe('2026-12-26');
});

it('removes only the open Tasks for today of the Kids a new Day Off covers, with no Ledger effect', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'America/Los_Angeles'));
    $today = ['household_date' => HouseholdClock::date('2026-11-30')];
    $avaOpen = Task::factory()->for($this->ava)->create($today);
    $avaCompleted = Task::factory()->for($this->ava)->create([...$today, 'status' => TaskStatus::Completed]);
    $avaYesterday = Task::factory()->for($this->ava)->create(['household_date' => HouseholdClock::date('2026-11-29')]);
    $benOpen = Task::factory()->for($this->ben)->create($today);

    $this->daysOff->add($this->ava, HouseholdClock::date('2026-11-30'), HouseholdClock::date('2026-12-02'));

    expect(Task::pluck('id')->sort()->values()->all())->toBe([$avaCompleted->id, $avaYesterday->id, $benOpen->id])
        ->and(Task::find($avaOpen->id))->toBeNull()
        ->and(LedgerEntry::count())->toBe(0);
});

it('cancels, rather than deletes, an open Task for today that has Ledger Entries, so they keep their Task', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'America/Los_Angeles'));
    $task = Task::factory()->for($this->ava)->create(['household_date' => HouseholdClock::date('2026-11-30'), 'due_at' => '2026-12-01 11:00:00']);
    $outcomes = app(TaskOutcomes::class);
    $outcomes->complete($task);
    $outcomes->uncomplete($task); // a tap and an un-tap: open again, two entries netting zero

    $this->daysOff->add($this->ava, HouseholdClock::date('2026-11-30'), HouseholdClock::date('2026-11-30'));

    expect($task->fresh()->status)->toBe(TaskStatus::Cancelled)
        ->and(LedgerEntry::where('task_id', $task->id)->count())->toBe(2)
        ->and(Task::showingOn(HouseholdClock::date('2026-11-30'))->count())->toBe(0)
        ->and(fn () => $outcomes->complete($task))->toThrow(TaskOutcomeRefused::class);
});

it('removes every Kid\'s open Tasks for today when a household Day Off covers today', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'America/Los_Angeles'));
    $today = ['household_date' => HouseholdClock::date('2026-11-30')];
    Task::factory()->for($this->ava)->create($today);
    Task::factory()->for($this->ben)->create($today);

    $this->daysOff->add(null, HouseholdClock::date('2026-11-29'), HouseholdClock::date('2026-11-30'));

    expect(Task::count())->toBe(0);
});

it('leaves today\'s Tasks alone when a new Day Off does not cover today', function () {
    // 01:00 on Dec 1 is still household date Nov 30, before the 03:00 Rollover.
    $this->travelTo(CarbonImmutable::parse('2026-12-01 01:00', 'America/Los_Angeles'));
    Task::factory()->for($this->ava)->create(['household_date' => HouseholdClock::date('2026-11-30')]);

    $this->daysOff->add($this->ava, HouseholdClock::date('2026-12-01'), HouseholdClock::date('2026-12-01'));

    expect(Task::count())->toBe(1);
});

it('says whether a Kid is off on a date, by their own Day Off or the household\'s, ends included', function (string $date, bool $off) {
    DayOff::factory()->for($this->ava)->create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-03']);
    DayOff::factory()->for($this->ben)->create(['starts_on' => '2026-12-04', 'ends_on' => '2026-12-04']);
    DayOff::factory()->create(['starts_on' => '2026-12-06', 'ends_on' => '2026-12-06']);

    expect($this->daysOff->isOff($this->ava, HouseholdClock::date($date)))->toBe($off);
})->with([
    'the day before' => ['2026-11-30', false],
    'the first day' => ['2026-12-01', true],
    'the last day' => ['2026-12-03', true],
    'another Kid\'s Day Off' => ['2026-12-04', false],
    'a household Day Off' => ['2026-12-06', true],
]);

it('previews the open Tasks for today that a new Day Off would remove', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'America/Los_Angeles'));
    $today = ['household_date' => HouseholdClock::date('2026-11-30')];
    $avaOpen = Task::factory()->for($this->ava)->create($today);
    Task::factory()->for($this->ava)->create([...$today, 'status' => TaskStatus::Completed]);
    $benOpen = Task::factory()->for($this->ben)->create($today);

    $preview = fn (?Kid $kid, string $start, string $end) => $this->daysOff
        ->tasksRemovedBy($kid, HouseholdClock::date($start), HouseholdClock::date($end))->pluck('id')->sort()->values()->all();

    expect($preview($this->ava, '2026-11-30', '2026-12-01'))->toBe([$avaOpen->id])
        ->and($preview(null, '2026-11-29', '2026-11-30'))->toBe([$avaOpen->id, $benOpen->id])
        ->and($preview($this->ava, '2026-12-01', '2026-12-02'))->toBe([]);
});

it('deletes an upcoming Day Off when it is removed', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'America/Los_Angeles'));
    $dayOff = DayOff::factory()->for($this->ava)->create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-03']);

    $this->daysOff->remove($dayOff);

    expect(DayOff::find($dayOff->id))->toBeNull();
});

it('ends a current Day Off today when it is removed, keeping the dates already begun', function (string $startsOn) {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'America/Los_Angeles'));
    $dayOff = DayOff::factory()->for($this->ava)->create(['starts_on' => $startsOn, 'ends_on' => '2026-12-03']);

    $this->daysOff->remove($dayOff);

    expect($dayOff->fresh())
        ->starts_on->toDateString()->toBe($startsOn)
        ->ends_on->toDateString()->toBe('2026-11-30');
})->with(['started earlier' => '2026-11-28', 'starting today' => '2026-11-30']);

it('refuses to remove a Day Off with nothing left after today', function (string $endsOn) {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'America/Los_Angeles'));
    $dayOff = DayOff::factory()->for($this->ava)->create(['starts_on' => '2026-11-27', 'ends_on' => $endsOn]);

    expect(fn () => $this->daysOff->remove($dayOff))->toThrow(DayOffIsPast::class)
        ->and($dayOff->fresh()->ends_on->toDateString())->toBe($endsOn);
})->with(['past' => '2026-11-29', 'ending today' => '2026-11-30']);

it('labels its dates without the year in the household\'s current year, by the household clock', function (string $local, string $label) {
    $this->travelTo(CarbonImmutable::parse($local, 'America/Los_Angeles'));
    $dayOff = DayOff::factory()->create(['starts_on' => '2026-12-31', 'ends_on' => '2026-12-31']);

    expect($dayOff->datesLabel())->toBe($label);
})->with([
    'New Year\'s Eve evening, already next year in UTC' => ['2026-12-31 20:00', 'Thu, Dec 31'],
    'the next year' => ['2027-01-02 12:00', 'Thu, Dec 31, 2026'],
]);
