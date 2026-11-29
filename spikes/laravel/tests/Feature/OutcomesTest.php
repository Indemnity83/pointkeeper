<?php

use App\Domain\RolloverRunner;
use App\Domain\TaskOutcomes;
use App\Enums\TaskStatus;
use App\Models\LedgerEntry;
use App\Models\Task;

beforeEach(function () {
    [$this->ava, $this->ben] = kids();
    chore(['name' => 'Feed the dogs', 'points' => 5, 'missed_penalty' => 2, 'assignment_mode' => 'rotation',
        'rotation_period' => 'per_week', 'rotation_anchor' => '2026-11-01', 'kid_ids' => [$this->ava->id, $this->ben->id]]);
    travelToLocal('2026-11-28 08:00');
    app(RolloverRunner::class)->catchUp();
    $this->task = Task::sole();
    $this->outcomes = app(TaskOutcomes::class);
});

it('completion posts a Ledger Entry and republishes state + attributes', function () {
    expect($this->outcomes->complete($this->task))->toBeTrue()
        ->and($this->outcomes->complete($this->task))->toBeFalse(); // duplicate MQTT delivery is a no-op

    expect(LedgerEntry::where('kid_id', $this->ben->id)->pluck('points')->all())->toBe([5])
        ->and(mqtt()->published['choreops/kid/ben/state'])->toBe('5')
        ->and(mqtt()->json('choreops/kid/ben/attributes'))->toMatchArray([
            'kid' => 'ben', 'name' => 'Ben', 'points' => 5, 'date' => '2026-11-28',
            'tasks' => [['id' => $this->task->id, 'chore' => 'Feed the dogs', 'points' => 5,
                'status' => 'completed', 'due' => '2026-11-29T03:00:00-08:00']],
        ]);
});

it('uncomplete is a same-day undo with a compensating entry', function () {
    $this->outcomes->complete($this->task);
    expect($this->outcomes->uncomplete($this->task))->toBeTrue()
        ->and($this->task->fresh()->status)->toBe(TaskStatus::Open)
        ->and(LedgerEntry::pluck('points')->all())->toBe([5, -5])
        ->and(mqtt()->published['choreops/kid/ben/state'])->toBe('0');

    $this->outcomes->complete($this->task);
    travelToLocal('2026-11-29 08:00');
    expect($this->outcomes->uncomplete($this->task))->toBeFalse(); // next day: needs a parent Correction
});

it('Correction posts compensating entries and never edits old ones', function () {
    travelToLocal('2026-11-29 08:00');
    app(RolloverRunner::class)->catchUp(); // Task missed → -2
    expect($this->task->fresh()->status)->toBe(TaskStatus::Missed)->and($this->ben->balance())->toBe(-2);

    $this->outcomes->correct($this->task, TaskStatus::Completed); // refund penalty + earn points: +7
    expect($this->ben->balance())->toBe(5);

    $this->outcomes->correct($this->task, TaskStatus::Missed); // reverse: -7
    expect($this->ben->balance())->toBe(-2)
        ->and(LedgerEntry::orderBy('id')->get(['points', 'reason'])->toArray())->toBe([
            ['points' => -2, 'reason' => 'missed_penalty'],
            ['points' => 7, 'reason' => 'correction'],
            ['points' => -7, 'reason' => 'correction'],
        ])
        ->and(mqtt()->published['choreops/kid/ben/state'])->toBe('-2')
        ->and(fn () => LedgerEntry::first()->update(['points' => 0]))->toThrow(LogicException::class);
});
