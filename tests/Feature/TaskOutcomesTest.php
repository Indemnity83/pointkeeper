<?php

use App\Domain\HouseholdClock;
use App\Domain\RolloverRunner;
use App\Domain\TaskOutcomeRefused;
use App\Domain\TaskOutcomes;
use App\Enums\LedgerReason;
use App\Enums\TaskStatus;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // No Perfect Day Bonus, so balances show only the Task's own entries (PerfectDayTest covers it).
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00', 'perfect_day_bonus' => 0]);
    $this->ben = Kid::factory()->create();
    // Nov 28's Task, 5 Points, Missed Penalty 2, open until the Nov 29 Rollover (03:00 PST).
    $this->task = Task::factory()->create([
        'kid_id' => $this->ben->id, 'household_date' => '2026-11-28',
        'points' => 5, 'missed_penalty' => 2, 'due_at' => '2026-11-29 11:00:00',
    ]);
    $this->outcomes = app(TaskOutcomes::class);
    travelToHouseholdTime('2026-11-28 08:00');
});

/** Travels to a wall-clock time in the household timezone. */
function travelToHouseholdTime(string $local): void
{
    test()->travelTo(CarbonImmutable::parse($local, 'America/Los_Angeles'));
}

/** Runs the Nov 29 Rollover at a household wall-clock time, closing the open Task as Missed. */
function missAtRollover(string $local): void
{
    travelToHouseholdTime($local);
    app(RolloverRunner::class)->process(HouseholdClock::date('2026-11-29'));
}

/** @return list<array{int, LedgerReason}> */
function ledgerFor(Task $task): array
{
    return LedgerEntry::query()->where('task_id', $task->id)->orderBy('id')
        ->get()->map(fn (LedgerEntry $entry) => [$entry->points, $entry->reason])->all();
}

it('completes an open Task and earns its Points', function () {
    $kid = $this->outcomes->complete($this->task);

    expect($this->task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($this->task->fresh()->completed_at)->not->toBeNull()
        ->and(ledgerFor($this->task))->toBe([[5, LedgerReason::TaskEarned]])
        ->and($kid->is($this->ben))->toBeTrue();
});

it('treats completing an already-Completed Task as a no-op', function () {
    $this->outcomes->complete($this->task);

    expect($this->outcomes->complete($this->task))->toBeNull()
        ->and(ledgerFor($this->task))->toBe([[5, LedgerReason::TaskEarned]]);
});

it('refuses to complete a Missed Task, which takes a Correction', function () {
    $this->task->update(['status' => TaskStatus::Missed]);

    expect(fn () => $this->outcomes->complete($this->task))->toThrow(TaskOutcomeRefused::class)
        ->and($this->task->fresh()->status)->toBe(TaskStatus::Missed)
        ->and(ledgerFor($this->task))->toBe([]);
});

it('un-completes a Completed Task while its Due Window is open, with a compensating entry', function () {
    $this->outcomes->complete($this->task);
    travelToHouseholdTime('2026-11-29 02:59');

    $kid = $this->outcomes->uncomplete($this->task);

    expect($this->task->fresh())->status->toBe(TaskStatus::Open)->completed_at->toBeNull()
        ->and(ledgerFor($this->task))->toBe([[5, LedgerReason::TaskEarned], [-5, LedgerReason::TaskUncompleted]])
        ->and($this->ben->balance())->toBe(0)
        ->and($kid->is($this->ben))->toBeTrue();
});

it('refuses to un-complete a Task once its Due Window has ended', function () {
    $this->outcomes->complete($this->task);
    travelToHouseholdTime('2026-11-29 03:00');

    expect(fn () => $this->outcomes->uncomplete($this->task))->toThrow(TaskOutcomeRefused::class)
        ->and($this->task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($this->ben->balance())->toBe(5);
});

it('corrects a Missed Task to Completed, reversing its Missed Penalty and earning its Points', function () {
    missAtRollover('2026-11-29 03:05');
    $parent = HouseholdParent::factory()->create();

    $kid = $this->outcomes->correct($this->task, TaskStatus::Completed, $parent, 'She did it before school');

    $correction = LedgerEntry::query()->where('reason', LedgerReason::Correction)->sole();
    expect($this->task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and(ledgerFor($this->task))->toBe([[-2, LedgerReason::MissedPenalty], [7, LedgerReason::Correction]])
        ->and($this->ben->balance())->toBe(5)
        ->and($correction)->parent_id->toBe($parent->id)->note->toBe('She did it before school')
        ->and($kid->is($this->ben))->toBeTrue();
});

it('treats repeating a Correction as a no-op', function () {
    missAtRollover('2026-11-29 03:05');
    $parent = HouseholdParent::factory()->create();
    $this->outcomes->correct($this->task, TaskStatus::Completed, $parent);

    expect($this->outcomes->correct($this->task, TaskStatus::Completed, $parent))->toBeNull()
        ->and($this->ben->balance())->toBe(5)
        ->and(ledgerFor($this->task))->toHaveCount(2);
});

it('corrects a Completed Task to Missed, reversing its Points and applying its Missed Penalty', function () {
    $this->outcomes->complete($this->task);
    travelToHouseholdTime('2026-11-29 08:00');

    $this->outcomes->correct($this->task, TaskStatus::Missed, HouseholdParent::factory()->create());

    expect($this->task->fresh()->status)->toBe(TaskStatus::Missed)
        ->and(ledgerFor($this->task))->toBe([[5, LedgerReason::TaskEarned], [-7, LedgerReason::Correction]])
        ->and($this->ben->balance())->toBe(-2);
});

it('corrects a Task Missed across downtime to Completed with only its Points, since its penalty was waived', function () {
    missAtRollover('2026-11-29 09:00'); // a late Rollover: downtime, no Missed Penalty
    expect($this->task->fresh()->status)->toBe(TaskStatus::Missed)->and($this->ben->balance())->toBe(0);

    $this->outcomes->correct($this->task, TaskStatus::Completed, HouseholdParent::factory()->create());

    expect(ledgerFor($this->task))->toBe([[5, LedgerReason::Correction]])
        ->and($this->ben->balance())->toBe(5);
});

it('keeps a downtime-waived Missed Penalty waived when the Task is corrected back to Missed', function () {
    missAtRollover('2026-11-29 09:00'); // a late Rollover: downtime, no Missed Penalty
    $parent = HouseholdParent::factory()->create();

    $this->outcomes->correct($this->task, TaskStatus::Completed, $parent);
    $this->outcomes->correct($this->task, TaskStatus::Missed, $parent);

    expect(ledgerFor($this->task))->toBe([[5, LedgerReason::Correction], [-5, LedgerReason::Correction]])
        ->and($this->ben->balance())->toBe(0);
});

it('refuses a Correction back to open', function () {
    $this->outcomes->complete($this->task);

    expect(fn () => $this->outcomes->correct($this->task, TaskStatus::Open, HouseholdParent::factory()->create()))
        ->toThrow(InvalidArgumentException::class)
        ->and($this->task->fresh()->status)->toBe(TaskStatus::Completed);
});

it('says what a Correction would change the balance by, before it is made', function () {
    expect($this->outcomes->correctionEffect($this->task, TaskStatus::Missed))->toBe(-2)
        ->and($this->outcomes->correctionEffect($this->task, TaskStatus::Completed))->toBe(5);

    $this->outcomes->complete($this->task);

    expect($this->outcomes->correctionEffect($this->task, TaskStatus::Missed))->toBe(-7)
        ->and($this->outcomes->correctionEffect($this->task, TaskStatus::Completed))->toBe(0);
});

it('offers a Correction to each outcome but open and the Task’s own', function () {
    expect($this->task->correctionOutcomes())->toBe([TaskStatus::Completed, TaskStatus::Missed]);

    $this->outcomes->complete($this->task);

    expect($this->task->fresh()->correctionOutcomes())->toBe([TaskStatus::Missed]);
});

it('treats un-completing a Task that is not Completed as a no-op', function () {
    expect($this->outcomes->uncomplete($this->task))->toBeNull()
        ->and(ledgerFor($this->task))->toBe([]);
});
