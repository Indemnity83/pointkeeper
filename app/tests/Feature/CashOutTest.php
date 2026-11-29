<?php

use App\Domain\CashOutRefused;
use App\Domain\CashOuts;
use App\Domain\Ledger;
use App\Enums\LedgerReason;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['conversion_rate' => 10, 'cash_out_minimum' => 5]);
    $this->kid = Kid::factory()->create();
    app(Ledger::class)->post($this->kid, LedgerReason::Adjustment, 100);
    $this->cashOuts = app(CashOuts::class);
});

it('prices a Cash-out in Points at the Conversion Rate', function () {
    expect($this->cashOuts->points(7))->toBe(70);
});

it('posts a Cash-out as a negative cash_out entry recording the parent', function () {
    $parent = HouseholdParent::factory()->create();

    $entry = $this->cashOuts->record($this->kid, 6, $parent);

    expect($entry->reason)->toBe(LedgerReason::CashOut)
        ->and($entry->points)->toBe(-60)
        ->and($entry->parent_id)->toBe($parent->id)
        ->and($this->kid->balance())->toBe(40);
});

it('allows a Cash-out at exactly the minimum or the whole balance', function (int $dollars) {
    $this->cashOuts->record($this->kid, $dollars, HouseholdParent::factory()->create());

    expect($this->kid->balance())->toBe(100 - $dollars * 10);
})->with([5, 10]);

it('refuses a Cash-out under the Cash-out minimum', function () {
    expect(fn () => $this->cashOuts->record($this->kid, 4, HouseholdParent::factory()->create()))
        ->toThrow(CashOutRefused::class);

    expect($this->kid->balance())->toBe(100);
});

it('refuses a Cash-out the balance can’t cover', function () {
    expect(fn () => $this->cashOuts->record($this->kid, 11, HouseholdParent::factory()->create()))
        ->toThrow(CashOutRefused::class);

    expect($this->kid->balance())->toBe(100);
});
