<?php

use App\Domain\HouseholdClock;
use App\Domain\TaskGenerator;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Models\Chore;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    [$this->ava, $this->ben] = Kid::factory()->count(2)->create()->all();
    $this->generator = app(TaskGenerator::class);
});

function householdDate(string $ymd): CarbonImmutable
{
    return HouseholdClock::date($ymd);
}

it('generates a Task per listed Kid for an Each Chore only on its RRULE dates, idempotently', function () {
    Chore::factory()->create(['rrule' => 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR'])
        ->assignKids([$this->ava, $this->ben]);

    expect($this->generator->generate(householdDate('2026-11-28')))->toBeEmpty(); // a Saturday

    $this->generator->generate(householdDate('2026-11-30')); // a Monday
    $this->generator->generate(householdDate('2026-11-30'));

    expect(Task::count())->toBe(2)
        ->and(Task::pluck('kid_id')->sort()->values()->all())->toBe([$this->ava->id, $this->ben->id]);
});

it('rotates per_week in Sunday-started weeks counted from the anchor, before the anchor too', function (string $date, string $kid) {
    $chore = Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-04')->create() // a Wednesday
        ->assignKids([$this->ava, $this->ben]);

    expect($this->generator->whoIsUp($chore, householdDate($date))?->id)->toBe($this->{$kid}->id);
})->with([
    'the Sunday of the anchor week' => ['2026-11-01', 'ava'],
    'the Saturday of the anchor week' => ['2026-11-07', 'ava'],
    'the next Sunday' => ['2026-11-08', 'ben'],
    'the Saturday after' => ['2026-11-14', 'ben'],
    'two Sundays on' => ['2026-11-15', 'ava'],
    'the Saturday before the anchor week' => ['2026-10-31', 'ben'],
    'two weeks before' => ['2026-10-24', 'ava'],
]);

it('rotates per_occurrence, counting RRULE occurrences from the anchor', function () {
    $chore = Chore::factory()->rotation(RotationPeriod::PerOccurrence, '2026-11-03')
        ->create(['rrule' => 'FREQ=WEEKLY;BYDAY=TU'])
        ->assignKids([$this->ava, $this->ben]);

    $whoIsUp = fn (string $date) => $this->generator->whoIsUp($chore, householdDate($date))?->id;

    expect(array_map($whoIsUp, ['2026-10-27', '2026-11-03', '2026-11-10', '2026-11-17', '2026-11-24']))
        ->toBe([$this->ben->id, $this->ava->id, $this->ben->id, $this->ava->id, $this->ben->id]);
});

it('generates one Task for a Rotation Chore, for the Kid who is up', function () {
    Chore::factory()->rotation(RotationPeriod::PerOccurrence, '2026-11-03')
        ->create(['rrule' => 'FREQ=WEEKLY;BYDAY=TU'])
        ->assignKids([$this->ava, $this->ben]);

    $tasks = $this->generator->generate(householdDate('2026-11-24'));

    expect($tasks)->toHaveCount(1)
        ->and($tasks[0]->kid_id)->toBe($this->ben->id);
});

it('consumes no per_occurrence turn on a day the Chore does not occur', function () {
    $cara = Kid::factory()->create();
    $chore = Chore::factory()->rotation(RotationPeriod::PerOccurrence, '2026-11-02')
        ->create(['rrule' => 'FREQ=WEEKLY;BYDAY=MO,FR'])
        ->assignKids([$this->ava, $this->ben, $cara]);

    $whoIsUp = fn (string $date) => $this->generator->whoIsUp($chore, householdDate($date))?->id;

    expect(array_map($whoIsUp, ['2026-11-02', '2026-11-06', '2026-11-09', '2026-11-13']))
        ->toBe([$this->ava->id, $this->ben->id, $cara->id, $this->ava->id]);
});

it('snapshots the Chore\'s Points and Missed Penalty, so editing the Chore leaves existing Tasks alone', function () {
    $chore = Chore::factory()->create(['points' => 3, 'missed_penalty' => 2])->assignKids([$this->ava]);
    $this->generator->generate(householdDate('2026-11-30'));

    $chore->update(['points' => 10, 'missed_penalty' => 5]);
    $this->generator->generate(householdDate('2026-11-30'));
    $this->generator->generate(householdDate('2026-12-01'));

    expect(Task::orderBy('household_date')->get(['points', 'missed_penalty'])->toArray())
        ->toBe([['points' => 3, 'missed_penalty' => 2], ['points' => 10, 'missed_penalty' => 5]]);
});

it('generates nothing for an archived Chore and keeps its existing Tasks', function () {
    $chore = Chore::factory()->create()->assignKids([$this->ava]);
    $this->generator->generate(householdDate('2026-11-30'));

    $chore->archive();

    expect($this->generator->generate(householdDate('2026-12-01')))->toBeEmpty()
        ->and(Task::count())->toBe(1);
});

it('passes over an archived Kid on a Rotation to the next in line', function () {
    $chore = Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-01')->create()
        ->assignKids([$this->ava, $this->ben]);
    $this->ava->update(['archived_at' => now()]);

    expect($this->generator->whoIsUp($chore->refresh(), householdDate('2026-11-01'))?->id)->toBe($this->ben->id)
        ->and($this->generator->generate(householdDate('2026-11-01')))->toHaveCount(1);
});

it('makes a same_day Task due at the next Rollover', function () {
    Chore::factory()->create()->assignKids([$this->ava]);

    [$task] = $this->generator->generate(householdDate('2026-10-31'));

    // DST ends Sun Nov 1 2026, so the next 03:00 is in PST.
    expect($task->due_at->utc()->toIso8601String())->toBe('2026-11-01T11:00:00+00:00');
});

it('makes an until_next Task due at the Rollover that opens the next occurrence', function () {
    Chore::factory()->create(['rrule' => 'FREQ=WEEKLY;BYDAY=TU', 'due_window' => DueWindow::UntilNext])
        ->assignKids([$this->ava]);

    [$task] = $this->generator->generate(householdDate('2026-11-24'));

    expect($task->due_at->utc()->toIso8601String())->toBe('2026-12-01T11:00:00+00:00');
});

it('previews who is up for the next per_week periods, one Sunday-started week each', function () {
    $chore = Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-01')->create()
        ->assignKids([$this->ava, $this->ben]);

    $turns = $this->generator->upcomingTurns($chore, householdDate('2026-11-11'), 4); // a Wednesday, Ben's week

    expect(array_map(fn (array $turn) => [$turn['date']->toDateString(), $turn['kid']?->id], $turns))->toBe([
        ['2026-11-11', $this->ben->id],
        ['2026-11-15', $this->ava->id],
        ['2026-11-22', $this->ben->id],
        ['2026-11-29', $this->ava->id],
    ]);
});

it('previews who is up for the next per_occurrence turns, one occurrence each', function () {
    $chore = Chore::factory()->rotation(RotationPeriod::PerOccurrence, '2026-11-03')
        ->create(['rrule' => 'FREQ=WEEKLY;BYDAY=TU,FR'])
        ->assignKids([$this->ava, $this->ben]);

    $turns = $this->generator->upcomingTurns($chore, householdDate('2026-11-04'), 4);

    expect(array_map(fn (array $turn) => [$turn['date']->toDateString(), $turn['kid']?->id], $turns))->toBe([
        ['2026-11-06', $this->ben->id],
        ['2026-11-10', $this->ava->id],
        ['2026-11-13', $this->ben->id],
        ['2026-11-17', $this->ava->id],
    ]);
});
