<?php

use App\Domain\Bounties;
use App\Domain\HouseholdClock;
use App\Domain\RolloverRunner;
use App\Enums\BountyStatus;
use App\Enums\LedgerReason;
use App\Models\Bounty;
use App\Models\HouseholdParent;
use App\Models\Kid;
use App\Models\LedgerEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-28 20:00:00');
    $this->bounties = app(Bounties::class);
    [$this->ava, $this->ben] = Kid::factory()->count(2)->create()->all();
    $this->bounty = Bounty::factory()->create(['name' => 'Wash the car', 'points' => 50]);
});

it('gives an open Bounty to the Kid who completes it and posts a bounty Ledger Entry', function () {
    expect($this->bounties->complete($this->bounty, $this->ava))->toBeTrue();

    $bounty = $this->bounty->fresh();
    expect($bounty->status)->toBe(BountyStatus::Taken)
        ->and($bounty->taken_by)->toBe($this->ava->id)
        ->and($bounty->taken_at->toDateTimeString())->toBe('2026-11-28 20:00:00')
        ->and($this->ava->balance())->toBe(50);

    $entry = $this->ava->ledgerEntries()->sole();
    expect($entry->reason)->toBe(LedgerReason::Bounty)
        ->and($entry->bounty->is($bounty))->toBeTrue();
});

it('lets only the first of two concurrent claims win', function () {
    // Both claims loaded the Bounty while it was still open.
    $avasCopy = Bounty::find($this->bounty->id);
    $bensCopy = Bounty::find($this->bounty->id);

    expect($this->bounties->complete($avasCopy, $this->ava))->toBeTrue()
        ->and($this->bounties->complete($bensCopy, $this->ben))->toBeFalse()
        ->and($this->bounty->fresh()->taken_by)->toBe($this->ava->id)
        ->and($this->ava->balance())->toBe(50)
        ->and($this->ben->balance())->toBe(0);
});

it('refuses to complete a Bounty that is not open', function (BountyStatus $status) {
    $this->bounty->update(['status' => $status]);

    expect($this->bounties->complete($this->bounty, $this->ben))->toBeFalse()
        ->and($this->bounty->fresh()->status)->toBe($status)
        ->and($this->ben->balance())->toBe(0);
})->with([BountyStatus::Taken, BountyStatus::Expired, BountyStatus::Cancelled]);

it('lets a parent cancel an open Bounty, after which no Kid can complete it', function () {
    expect($this->bounties->cancel($this->bounty))->toBeTrue()
        ->and($this->bounty->fresh()->status)->toBe(BountyStatus::Cancelled)
        ->and($this->bounties->complete($this->bounty, $this->ava))->toBeFalse();
});

it('refuses to cancel a Bounty that is not open', function () {
    $this->bounties->complete($this->bounty, $this->ava);

    expect($this->bounties->cancel($this->bounty))->toBeFalse()
        ->and($this->bounty->fresh()->status)->toBe(BountyStatus::Taken)
        ->and($this->ava->balance())->toBe(50);
});

it('lets a parent reverse a taken Bounty with a compensating Correction, reopening it', function () {
    $this->bounties->complete($this->bounty, $this->ava);
    $parent = HouseholdParent::factory()->create();
    $this->actingAs($parent);

    expect($this->bounties->reverse($this->bounty))->toBeTrue();

    $bounty = $this->bounty->fresh();
    expect($bounty->status)->toBe(BountyStatus::Open)
        ->and($bounty->taken_by)->toBeNull()
        ->and($bounty->taken_at)->toBeNull()
        ->and($this->ava->balance())->toBe(0);

    $correction = $this->ava->ledgerEntries()->latest('id')->first();
    expect($correction->reason)->toBe(LedgerReason::Correction)
        ->and($correction->points)->toBe(-50)
        ->and($correction->bounty_id)->toBe($bounty->id)
        ->and($correction->parent_id)->toBe($parent->id);
});

it('lets another Kid complete a reversed Bounty, leaving the first Kid at zero', function () {
    $this->bounties->complete($this->bounty, $this->ava);
    $this->bounties->reverse($this->bounty);

    expect($this->bounties->complete($this->bounty, $this->ben))->toBeTrue()
        ->and($this->bounties->reverse($this->bounty))->toBeTrue()
        ->and($this->ava->balance())->toBe(0)
        ->and($this->ben->balance())->toBe(0);
});

it('refuses a reversal made from a stale view of who took the Bounty', function () {
    $this->bounties->complete($this->bounty, $this->ava);
    $stale = Bounty::find($this->bounty->id);
    $this->bounties->reverse($this->bounty);
    $this->bounties->complete($this->bounty, $this->ben);

    expect($this->bounties->reverse($stale))->toBeFalse()
        ->and($this->bounty->fresh()->taken_by)->toBe($this->ben->id)
        ->and($this->ben->balance())->toBe(50);
});

it('keeps a Bounty open through its expiry date and expires it, without penalty, at the next Rollover', function () {
    $this->bounty->update(['expires_on' => HouseholdClock::date('2026-12-01')]);
    $runner = app(RolloverRunner::class);

    $runner->process(HouseholdClock::date('2026-12-01'));
    expect($this->bounty->fresh()->status)->toBe(BountyStatus::Open);

    $runner->process(HouseholdClock::date('2026-12-02'));
    expect($this->bounty->fresh()->status)->toBe(BountyStatus::Expired)
        ->and($this->bounties->complete($this->bounty, $this->ava))->toBeFalse()
        ->and(LedgerEntry::count())->toBe(0);
});

it('leaves taken and never-expiring Bounties alone at Rollover', function () {
    $taken = Bounty::factory()->create(['expires_on' => HouseholdClock::date('2026-11-30')]);
    $this->bounties->complete($taken, $this->ava);

    app(RolloverRunner::class)->process(HouseholdClock::date('2026-12-02'));

    expect($taken->fresh()->status)->toBe(BountyStatus::Taken)
        ->and($this->bounty->fresh()->status)->toBe(BountyStatus::Open);
});

it('refuses to reverse a Bounty that is not taken', function (BountyStatus $status) {
    $this->bounty->update(['status' => $status]);

    expect($this->bounties->reverse($this->bounty))->toBeFalse()
        ->and($this->bounty->fresh()->status)->toBe($status)
        ->and(LedgerEntry::count())->toBe(0);
})->with([BountyStatus::Open, BountyStatus::Expired, BountyStatus::Cancelled]);

it('sums up each status in its meta line: the last day, who took it and when, or when it was posted', function () {
    $taker = Kid::factory()->create(['name' => 'Cam']);
    $open = Bounty::factory()->create(['expires_on' => '2026-12-01']);
    $taken = Bounty::factory()->create(['status' => BountyStatus::Taken, 'taken_by' => $taker->id, 'taken_at' => '2026-11-28 20:00:00']);
    $expired = Bounty::factory()->create(['status' => BountyStatus::Expired, 'expires_on' => '2026-11-20']);
    $cancelled = Bounty::factory()->create(['status' => BountyStatus::Cancelled]);

    expect($open->meta('America/Los_Angeles'))->toContain('Tue, Dec 1')
        ->and($taken->meta('America/Los_Angeles'))->toContain('Cam')->toContain('Nov 28, 12:00pm')
        ->and($expired->meta('America/Los_Angeles'))->toContain('Fri, Nov 20')
        ->and($cancelled->meta('America/Los_Angeles'))->toContain('Nov 28');
});
