<?php

use App\Domain\Ledger;
use App\Enums\LedgerReason;
use App\Models\Bounty;
use App\Models\HouseholdParent;
use App\Models\Kid;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->ledger = app(Ledger::class);
    $this->kid = Kid::factory()->create();
});

it('makes a Kid\'s balance the sum of their Ledger Entries', function () {
    $this->ledger->post($this->kid, LedgerReason::TaskEarned, 10);
    $this->ledger->post($this->kid, LedgerReason::Bonus, 5);
    $this->ledger->post($this->kid, LedgerReason::CashOut, -12);

    expect($this->kid->balance())->toBe(3);
});

it('lists Kids with their balance, zero for a Kid with no entries', function () {
    $ben = Kid::factory()->create();
    $this->ledger->post($this->kid, LedgerReason::TaskEarned, 10);
    $this->ledger->post($this->kid, LedgerReason::MissedPenalty, -3);

    $balances = Kid::withBalance()->orderByDesc('balance')->pluck('balance', 'id');

    expect($balances->all())->toBe([$this->kid->id => 7, $ben->id => 0]);
});

it('answers a balance from loaded Ledger Entries', function () {
    $this->ledger->post($this->kid, LedgerReason::TaskEarned, 10);
    $kid = Kid::with('ledgerEntries')->find($this->kid->id);

    DB::enableQueryLog();

    expect($kid->balance())->toBe(10)
        ->and(DB::getQueryLog())->toBeEmpty();
});

it('lets a Kid\'s balance go negative', function () {
    $this->ledger->post($this->kid, LedgerReason::MissedPenalty, -4);

    expect($this->kid->balance())->toBe(-4);
});

it('refuses to update a Ledger Entry', function () {
    $entry = $this->ledger->post($this->kid, LedgerReason::TaskEarned, 10);

    expect(fn () => $entry->update(['points' => 99]))->toThrow(LogicException::class);
    expect($this->kid->balance())->toBe(10);
});

it('refuses to delete a Ledger Entry', function () {
    $entry = $this->ledger->post($this->kid, LedgerReason::TaskEarned, 10);

    expect(fn () => $entry->delete())->toThrow(LogicException::class);
    expect($this->kid->balance())->toBe(10);
});

it('records the signed-in parent as the one who posted an entry', function () {
    $parent = HouseholdParent::factory()->create();
    Auth::setUser($parent);

    $entry = $this->ledger->post($this->kid, LedgerReason::Bonus, 5, note: 'Helped with dinner');

    expect($entry->fresh())
        ->parent_id->toBe($parent->id)
        ->note->toBe('Helped with dinner')
        ->reason->toBe(LedgerReason::Bonus)
        ->and($entry->fresh()->parent->is($parent))->toBeTrue();
});

it('keeps an entry, with no parent, when its parent is removed', function () {
    $parent = HouseholdParent::factory()->create();
    Auth::setUser($parent);
    $entry = $this->ledger->post($this->kid, LedgerReason::Bonus, 5);

    $parent->delete();

    expect($entry->fresh())->not->toBeNull()
        ->parent_id->toBeNull()
        ->and($this->kid->balance())->toBe(5);
});

it('records no parent for an automatic entry', function () {
    $entry = $this->ledger->post($this->kid, LedgerReason::PerfectDay, 3);

    expect($entry->fresh()->parent_id)->toBeNull();
});

it('records the Task or Bounty an entry is for', function () {
    $task = Task::factory()->create(['kid_id' => $this->kid->id]);
    $forTask = $this->ledger->post($this->kid, LedgerReason::TaskEarned, 2, taskId: $task->id);
    $bounty = Bounty::factory()->create();
    $forBounty = $this->ledger->post($this->kid, LedgerReason::Bounty, 8, bountyId: $bounty->id);

    expect($forTask->fresh())->task_id->toBe($task->id)->bounty_id->toBeNull()
        ->and($forTask->fresh()->task->is($task))->toBeTrue();
    expect($forBounty->fresh())->bounty_id->toBe($bounty->id)->task_id->toBeNull()
        ->and($forBounty->fresh()->bounty->is($bounty))->toBeTrue();
});
