<?php

use App\Domain\RolloverRunner;
use App\Models\LedgerEntry;
use App\Models\Rollover;
use App\Models\Task;

beforeEach(function () {
    [$this->ava, $this->ben] = kids();
    $this->feed = chore(['name' => 'Feed the dogs', 'points' => 5, 'missed_penalty' => 2, 'assignment_mode' => 'rotation',
        'rotation_period' => 'per_week', 'rotation_anchor' => '2026-11-01', 'kid_ids' => [$this->ava->id, $this->ben->id]]);
    $this->trash = chore(['name' => 'Take out trash', 'points' => 3, 'rrule' => 'FREQ=WEEKLY;BYDAY=TU', 'due_window' => 'until_next',
        'assignment_mode' => 'rotation', 'rotation_period' => 'per_occurrence', 'rotation_anchor' => '2026-11-03',
        'kid_ids' => [$this->ava->id, $this->ben->id]]);
});

function runner(): RolloverRunner
{
    return app(RolloverRunner::class);
}

it('first boot processes only the current household date', function () {
    travelToLocal('2026-11-24 02:00'); // before Rollover: still household date Nov 23
    expect(runner()->catchUp())->toBe(['2026-11-23']);
});

it('catches up every missed Rollover in order after 3 days down, and is idempotent', function () {
    travelToLocal('2026-11-23 08:00'); // Monday
    runner()->catchUp();
    expect(Task::count())->toBe(1); // feed (Ben's week: Nov 22-28)

    // App down from Mon morning until Thu 09:00 → Rollovers for Tue, Wed, Thu were missed.
    travelToLocal('2026-11-26 09:00');
    expect(runner()->catchUp())->toBe(['2026-11-24', '2026-11-25', '2026-11-26']);

    // Feed: Mon, Tue, Wed missed (Thu still open). Trash (Tue, until_next) still open until next Tue.
    expect(Task::where('status', 'missed')->count())->toBe(3)
        ->and(Task::where('status', 'open')->pluck('household_date')->map->format('Y-m-d')->sort()->values()->all())
        ->toBe(['2026-11-24', '2026-11-26'])
        ->and($this->ben->balance())->toBe(-6)
        ->and(LedgerEntry::where('reason', 'missed_penalty')->count())->toBe(3);

    // Re-running (e.g. a restart loop) changes nothing.
    $before = [Task::count(), LedgerEntry::count(), Rollover::count()];
    expect(runner()->catchUp())->toBe([])
        ->and(runner()->process(d('2026-11-25')))->toBeFalse()
        ->and([Task::count(), LedgerEntry::count(), Rollover::count()])->toBe($before);
});

it('closes until_next Tasks at the next occurrence and hands the turn on', function () {
    travelToLocal('2026-11-24 08:00');
    runner()->catchUp();
    $trash = Task::where('chore_id', $this->trash->id)->sole();
    expect($trash->kid_id)->toBe($this->ben->id); // 4th occurrence since anchor

    travelToLocal('2026-11-30 23:00');
    runner()->catchUp();
    expect($trash->fresh()->status->value)->toBe('open');

    travelToLocal('2026-12-01 03:00');
    runner()->catchUp();
    expect($trash->fresh()->status->value)->toBe('missed')
        ->and(Task::where('chore_id', $this->trash->id)->whereDate('household_date', '2026-12-01')->sole()->kid_id)
        ->toBe($this->ava->id)
        ->and(LedgerEntry::where('task_id', $trash->id)->count())->toBe(0); // penalty 0 → no entry
});
