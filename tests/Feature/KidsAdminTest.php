<?php

use App\Domain\Ledger;
use App\Enums\LedgerReason;
use App\Models\HouseholdParent;
use App\Models\Kid;
use App\Mqtt\StatePublisher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/** Binds a StatePublisher that records what each change republished: a Kid's id, or 'all'. */
function recordKidRepublishes(): ArrayObject
{
    $republished = new ArrayObject;

    app()->instance(StatePublisher::class, new class($republished) implements StatePublisher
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

    return $republished;
}

it('lists every kid with their balance, linking to their page', function () {
    $ben = Kid::factory()->create(['name' => 'Ben']);
    app(Ledger::class)->post($ben, LedgerReason::Adjustment, -15);

    $this->asParent()
        ->get(route('kids.index'))
        ->assertOk()
        ->assertSee('href="'.route('kids.show', $ben).'"', escape: false)
        ->assertSee('data-test="balance-'.$ben->id.'"', escape: false)
        ->assertSee('−15 pts');
});

it('adds a kid with a slug from their name and republishes everything', function () {
    $republished = recordKidRepublishes();

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::kids.index')
        ->assertSeeHtml('wire:submit="add"')
        ->set('name', 'Mia Rose')
        ->set('color', '#14b8a6')
        ->set('avatar', '🦊')
        ->call('add')
        ->assertHasNoErrors();

    $kid = Kid::sole();

    expect($kid->slug)->toBe('mia_rose')
        ->and($kid->color)->toBe('#14b8a6')
        ->and($kid->avatar)->toBe('🦊')
        ->and($republished->getArrayCopy())->toBe(['all']);
});

it('refuses a kid without a name, a color or an avatar', function () {
    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::kids.index')
        ->set('color', 'teal')
        ->call('add')
        ->assertHasErrors(['name' => 'required', 'color' => 'regex', 'avatar' => 'required']);

    expect(Kid::count())->toBe(0);
});

it('puts a new kid last in the household’s order', function () {
    Kid::factory()->create(['sort_order' => 3]);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::kids.index')
        ->set('name', 'Mia')
        ->set('color', '#14b8a6')
        ->set('avatar', '🦊')
        ->call('add');

    expect(Kid::where('name', 'Mia')->sole()->sort_order)->toBe(4);
});

it('reorders kids on a drop and republishes them', function () {
    $republished = recordKidRepublishes();
    [$a, $b, $c] = Kid::factory()->count(3)->sequence(fn ($s) => ['sort_order' => $s->index])->create();

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::kids.index')
        ->assertSeeHtml('wire:sort="reorder"')
        ->call('reorder', $c->id, 0);

    expect(Kid::active()->pluck('id')->all())->toBe([$c->id, $a->id, $b->id])
        ->and($republished->getArrayCopy())->toBe(['all']);
});
