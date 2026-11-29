<?php

use App\Domain\HouseholdClock;
use App\Domain\TaskGenerator;
use App\Models\Task;

beforeEach(fn () => [$this->ava, $this->ben] = kids());

function gen(): TaskGenerator
{
    return app(TaskGenerator::class);
}

it('generates a Task per listed kid for "each" chores only on RRULE dates, idempotently', function () {
    chore(['name' => 'Backpack', 'rrule' => 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', 'kid_ids' => [$this->ava->id, $this->ben->id]]);

    expect(gen()->generateFor(d('2026-11-28')))->toBeEmpty(); // Saturday
    gen()->generateFor(d('2026-11-30')); // Monday
    gen()->generateFor(d('2026-11-30'));

    expect(Task::count())->toBe(2)
        ->and(Task::pluck('kid_id')->sort()->values()->all())->toBe([$this->ava->id, $this->ben->id]);
});

it('rotates per_week with weeks starting Sunday, computed from the anchor', function () {
    $c = chore(['rrule' => 'FREQ=DAILY', 'assignment_mode' => 'rotation', 'rotation_period' => 'per_week',
        'rotation_anchor' => '2026-11-04', 'kid_ids' => [$this->ava->id, $this->ben->id]]); // anchor is a Wednesday

    $who = fn ($date) => gen()->assigneesFor($c, d($date))[0];
    expect($who('2026-11-01'))->toBe($this->ava->id)  // Sun of the anchor week
        ->and($who('2026-11-07'))->toBe($this->ava->id)  // Sat
        ->and($who('2026-11-08'))->toBe($this->ben->id)  // next Sunday flips
        ->and($who('2026-11-14'))->toBe($this->ben->id)
        ->and($who('2026-11-15'))->toBe($this->ava->id)
        ->and($who('2026-10-31'))->toBe($this->ben->id); // before the anchor still works
});

it('rotates per_occurrence, counting RRULE occurrences since the anchor', function () {
    $c = chore(['rrule' => 'FREQ=WEEKLY;BYDAY=TU', 'due_window' => 'until_next', 'assignment_mode' => 'rotation', 'rotation_period' => 'per_occurrence',
        'rotation_anchor' => '2026-11-03', 'kid_ids' => [$this->ava->id, $this->ben->id]]);

    $who = fn ($date) => gen()->assigneesFor($c, d($date))[0];
    expect([$who('2026-11-03'), $who('2026-11-10'), $who('2026-11-17'), $who('2026-11-24')])
        ->toBe([$this->ava->id, $this->ben->id, $this->ava->id, $this->ben->id]);

    $tasks = gen()->generateFor(d('2026-11-24'));
    expect($tasks)->toHaveCount(1)->and($tasks[0]->kid_id)->toBe($this->ben->id)
        // until_next: open until the next occurrence's household day starts (Tue Dec 1, 03:00 local)
        ->and($tasks[0]->due_at->utc()->toIso8601String())->toBe('2026-12-01T11:00:00+00:00');
});

it('rotation per_occurrence skips non-occurrence days (no turn is consumed)', function () {
    $c = chore(['rrule' => 'FREQ=WEEKLY;BYDAY=MO,FR', 'assignment_mode' => 'rotation', 'rotation_period' => 'per_occurrence',
        'rotation_anchor' => '2026-11-02', 'kid_ids' => [$this->ava->id, $this->ben->id, 99]]);

    expect(gen()->rotationIndex($c, d('2026-11-02')))->toBe(0)
        ->and(gen()->rotationIndex($c, d('2026-11-06')))->toBe(1)
        ->and(gen()->rotationIndex($c, d('2026-11-09')))->toBe(2)
        ->and(gen()->rotationIndex($c, d('2026-11-13')))->toBe(0);
});

it('maps instants to household dates around Rollover and across DST', function () {
    $clock = new HouseholdClock('America/Los_Angeles', '03:00');
    $at = fn ($local) => $clock->dateFor(Carbon\CarbonImmutable::parse($local, 'America/Los_Angeles'))->format('Y-m-d');

    expect($at('2026-11-28 02:59'))->toBe('2026-11-27')
        ->and($at('2026-11-28 03:00'))->toBe('2026-11-28')
        // DST ends Sun Nov 1 2026 (01:00-02:00 repeats); 03:00 is unambiguous
        ->and($clock->endOf(d('2026-10-31'))->toIso8601String())->toBe('2026-11-01T11:00:00+00:00')
        ->and($clock->endOf(d('2026-10-30'))->toIso8601String())->toBe('2026-10-31T10:00:00+00:00')
        // DST starts Mar 8 2026: household day Mar 7 is only 23h long
        ->and($clock->startOf(d('2026-03-08'))->diffInHours($clock->startOf(d('2026-03-07'))))->toEqual(-23.0);
});
