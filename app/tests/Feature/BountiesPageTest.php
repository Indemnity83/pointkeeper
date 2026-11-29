<?php

use App\Domain\Bounties;
use App\Enums\BountyStatus;
use App\Enums\LedgerReason;
use App\Models\Bounty;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Mqtt\StatePublisher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    // 01:00 on Nov 29 is still household date Nov 28.
    $this->travelTo(CarbonImmutable::parse('2026-11-29 01:00', 'America/Los_Angeles'));
    $this->parent = HouseholdParent::factory()->create();
});

it('posts a Bounty with an expiry date, records the parent and republishes the household', function () {
    $this->mock(StatePublisher::class)->shouldReceive('publishKids')->once()->with([]);

    Livewire::actingAs($this->parent)
        ->test('pages::bounties.index')
        ->assertSeeHtml('wire:submit="post"')
        ->set('name', 'Wash the car')
        ->set('points', 50)
        ->set('expiresOn', '2026-12-01')
        ->call('post')
        ->assertHasNoErrors();

    expect(Bounty::query()->sole())
        ->name->toBe('Wash the car')
        ->points->toBe(50)
        ->status->toBe(BountyStatus::Open)
        ->created_by->toBe($this->parent->id)
        ->and(Bounty::query()->sole()->expires_on->toDateString())->toBe('2026-12-01');
});

it('refuses an expiry date before the household’s today', function () {
    $this->mock(StatePublisher::class)->shouldNotReceive('publishKids');

    Livewire::actingAs($this->parent)
        ->test('pages::bounties.index')
        ->set('name', 'Wash the car')
        ->set('points', 50)
        ->set('expiresOn', '2026-11-27')
        ->call('post')
        ->assertHasErrors(['expiresOn' => 'after_or_equal']);

    expect(Bounty::query()->count())->toBe(0);
});

it('lists Bounties grouped by status, with who took one', function () {
    $ben = Kid::factory()->create(['name' => 'Ben']);
    $open = Bounty::factory()->create();
    $taken = Bounty::factory()->create(['status' => BountyStatus::Taken, 'taken_by' => $ben->id, 'taken_at' => now()]);
    $expired = Bounty::factory()->create(['status' => BountyStatus::Expired, 'expires_on' => '2026-11-20']);
    $cancelled = Bounty::factory()->create(['status' => BountyStatus::Cancelled]);

    $html = $this->asParent()
        ->get(route('bounties.index'))
        ->assertOk()
        ->getContent();

    foreach ([[$open, 'open'], [$taken, 'taken'], [$expired, 'expired'], [$cancelled, 'cancelled']] as [$bounty, $group]) {
        expect($html)->toMatch('/data-test="group-'.$group.'"((?!data-test="group-).)*data-test="bounty-'.$bounty->id.'"/s');
    }

    expect($html)->toContain($ben->name);
});

it('cancels an open Bounty and republishes the household', function () {
    $this->mock(StatePublisher::class)->shouldReceive('publishKids')->once()->with([]);
    $bounty = Bounty::factory()->create();

    Livewire::actingAs($this->parent)
        ->test('pages::bounties.index')
        ->call('open', $bounty->id)
        ->assertSeeHtml('data-test="open-cancel"')
        ->call('cancel')
        ->assertSet('bountyId', null);

    expect($bounty->fresh()->status)->toBe(BountyStatus::Cancelled);
});

it('refuses to cancel a Bounty taken meanwhile and republishes nothing', function () {
    $this->mock(StatePublisher::class)->shouldNotReceive('publishKids');
    $bounty = Bounty::factory()->create();

    $page = Livewire::actingAs($this->parent)
        ->test('pages::bounties.index')
        ->call('open', $bounty->id);

    app(Bounties::class)->complete($bounty, Kid::factory()->create());

    $page->call('cancel');

    expect($bounty->fresh()->status)->toBe(BountyStatus::Taken);
});

it('reverses a taken Bounty with a compensating entry by the parent, republishing the kid and household', function () {
    $ben = Kid::factory()->create();
    $bounty = Bounty::factory()->create(['points' => 50]);
    app(Bounties::class)->complete($bounty, $ben);
    $this->mock(StatePublisher::class)->shouldReceive('publishKids')->once()->with([$ben->id]);

    Livewire::actingAs($this->parent)
        ->test('pages::bounties.index')
        ->call('open', $bounty->id)
        ->assertSeeHtml('data-test="open-reverse"')
        ->call('reverse')
        ->assertSet('bountyId', null);

    expect($bounty->fresh()->status)->toBe(BountyStatus::Open)
        ->and($ben->balance())->toBe(0)
        ->and(LedgerEntry::query()->where('reason', LedgerReason::Correction)->sole())
        ->points->toBe(-50)
        ->parent_id->toBe($this->parent->id);
});
