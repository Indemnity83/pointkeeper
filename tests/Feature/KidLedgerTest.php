<?php

use App\Domain\Ledger;
use App\Enums\LedgerReason;
use App\Models\Chore;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Models\Task;
use App\Mqtt\StatePublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['conversion_rate' => 10, 'cash_out_minimum' => 5]);
    $this->ben = Kid::factory()->create(['name' => 'Ben']);
    $this->parent = HouseholdParent::factory()->create(['name' => 'Dana']);

    $this->republished = new ArrayObject;
    app()->instance(StatePublisher::class, new class($this->republished) implements StatePublisher
    {
        public function __construct(private ArrayObject $republished) {}

        public function publishAll(): void
        {
            $this->republished[] = 'all';
        }

        public function publishKids(array $kidIds): void
        {
            foreach ($kidIds as $kidId) {
                $this->republished[] = $kidId;
            }
        }
    });
});

function benPage(): Testable
{
    return Livewire::actingAs(test()->parent)->test('pages::kids.show', ['kid' => test()->ben]);
}

it('opens a kid’s page by their slug', function () {
    $this->asParent()
        ->get('/kids/'.$this->ben->slug)
        ->assertOk()
        ->assertSee('data-test="ledger"', escape: false);
});

it('shows the Ledger newest first with each entry’s running balance, linked Task, note and parent', function () {
    $ledger = app(Ledger::class);
    $task = Task::factory()->create([
        'kid_id' => $this->ben->id,
        'chore_id' => Chore::factory()->create(['name' => 'Feed the dogs'])->id,
    ]);
    $earned = $ledger->post($this->ben, LedgerReason::TaskEarned, 30, taskId: $task->id);
    $cashOut = $ledger->post($this->ben, LedgerReason::CashOut, -50, note: 'Ice cream', parent: $this->parent);

    benPage()
        ->assertSeeHtml('data-test="entry-'.$cashOut->id.'"')
        ->assertSeeInOrder(['data-test="entry-'.$cashOut->id.'"', 'data-test="entry-'.$earned->id.'"'])
        ->assertSeeHtml('data-test="running-'.$earned->id.'"')
        ->assertSee(['Feed the dogs', 'Ice cream', 'Dana', LedgerReason::CashOut->label()])
        ->assertSee('−20 pts');
});

it('marks only a Missed Penalty in the Ledger as missed, not other Points owed back', function () {
    $ledger = app(Ledger::class);
    $ledger->post($this->ben, LedgerReason::MissedPenalty, -2);
    $ledger->post($this->ben, LedgerReason::CashOut, -10, parent: $this->parent);

    expect(substr_count(benPage()->html(), 'data-missed='))->toBe(1);
});

it('pages a long Ledger', function () {
    $ledger = app(Ledger::class);
    $entries = collect(range(1, 30))->map(fn () => $ledger->post($this->ben, LedgerReason::Bonus, 1));

    benPage()
        ->assertSeeHtml('data-test="entry-'.$entries->last()->id.'"')
        ->assertDontSeeHtml('data-test="entry-'.$entries->first()->id.'"');
});

it('gives a Bonus recording the parent and republishes the kid', function () {
    benPage()
        ->call('open', 'bonus')
        ->assertSeeHtml('wire:submit="giveBonus"')
        ->set('points', '15')
        ->set('note', 'Helped with groceries')
        ->call('giveBonus')
        ->assertHasNoErrors();

    $entry = LedgerEntry::sole();
    expect($entry->reason)->toBe(LedgerReason::Bonus)
        ->and($entry->points)->toBe(15)
        ->and($entry->note)->toBe('Helped with groceries')
        ->and($entry->parent_id)->toBe($this->parent->id)
        ->and($this->republished->getArrayCopy())->toBe([$this->ben->id]);
});

it('refuses a Bonus of no Points', function (string $points) {
    benPage()
        ->set('points', $points)
        ->call('giveBonus')
        ->assertHasErrors('points');

    expect(LedgerEntry::count())->toBe(0);
})->with(['', '0', '-5']);

it('makes an Adjustment of signed Points with its note', function () {
    benPage()
        ->call('open', 'adjustment')
        ->assertSeeHtml('wire:submit="adjust"')
        ->set('points', '-12')
        ->set('note', 'Opening balance from Chore Ops')
        ->call('adjust')
        ->assertHasNoErrors();

    $entry = LedgerEntry::sole();
    expect($entry->reason)->toBe(LedgerReason::Adjustment)
        ->and($entry->points)->toBe(-12)
        ->and($entry->parent_id)->toBe($this->parent->id)
        ->and($this->republished->getArrayCopy())->toBe([$this->ben->id]);
});

it('refuses an Adjustment without a note or of zero', function () {
    benPage()
        ->set('points', '0')
        ->call('adjust')
        ->assertHasErrors(['note' => 'required', 'points']);

    expect(LedgerEntry::count())->toBe(0);
});

it('prices a Cash-out in Points before it is recorded', function () {
    app(Ledger::class)->post($this->ben, LedgerReason::Adjustment, 100);

    benPage()
        ->call('open', 'cash-out')
        ->set('dollars', '6')
        ->assertSeeHtml('data-test="cash-out-points"')
        ->assertSee('60 pts');

    expect($this->ben->balance())->toBe(100);
});

it('records a Cash-out as a cash_out entry recording the parent and republishes the kid', function () {
    app(Ledger::class)->post($this->ben, LedgerReason::Adjustment, 100);

    benPage()
        ->set('dollars', '6')
        ->assertSeeHtml('wire:submit="cashOut"')
        ->call('cashOut')
        ->assertHasNoErrors();

    $entry = LedgerEntry::where('reason', LedgerReason::CashOut)->sole();
    expect($entry->points)->toBe(-60)
        ->and($entry->parent_id)->toBe($this->parent->id)
        ->and($this->ben->balance())->toBe(40)
        ->and($this->republished->getArrayCopy())->toBe([$this->ben->id]);
});

it('refuses a Cash-out below the minimum or beyond the balance', function (string $dollars) {
    app(Ledger::class)->post($this->ben, LedgerReason::Adjustment, 100);

    benPage()
        ->set('dollars', $dollars)
        ->call('cashOut')
        ->assertHasErrors('dollars');

    expect($this->ben->balance())->toBe(100)
        ->and($this->republished->getArrayCopy())->toBe([]);
})->with(['below the minimum' => '4', 'beyond the balance' => '11']);

it('edits a kid’s profile but never their slug, and republishes them', function () {
    $slug = $this->ben->slug;

    benPage()
        ->call('open', 'edit-kid')
        ->assertSet('name', 'Ben')
        ->set('name', 'Benjamin')
        ->set('color', '#f97316')
        ->set('avatar', '🚀')
        ->call('save')
        ->assertHasNoErrors();

    $ben = $this->ben->fresh();
    expect($ben->name)->toBe('Benjamin')
        ->and($ben->slug)->toBe($slug)
        ->and($ben->avatar)->toBe('🚀')
        ->and($this->republished->getArrayCopy())->toBe([$this->ben->id]);
});

it('archives a kid, keeping their Ledger, and republishes everything', function () {
    app(Ledger::class)->post($this->ben, LedgerReason::Adjustment, 10);

    benPage()
        ->assertSeeHtml('wire:submit="archive"')
        ->call('archive');

    expect($this->ben->fresh()->isArchived())->toBeTrue()
        ->and($this->ben->balance())->toBe(10)
        ->and(Kid::active()->count())->toBe(0)
        ->and($this->republished->getArrayCopy())->toBe(['all']);
});
