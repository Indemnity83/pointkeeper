<?php

use App\Models\DayOff;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\Task;
use App\Mqtt\StatePublisher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    // 08:00 on household date Nov 28.
    $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00', 'America/Los_Angeles'));
    $this->ava = Kid::factory()->create(['name' => 'Ava']);
    $this->ben = Kid::factory()->create(['name' => 'Ben']);
    Kid::factory()->create(['archived_at' => now()]);

    $this->republished = new ArrayObject;
    app()->instance(StatePublisher::class, new class($this->republished) implements StatePublisher
    {
        public function __construct(private ArrayObject $republished) {}

        public function publishAll(): void {}

        public function publishKids(array $kidIds): void
        {
            foreach ($kidIds as $kidId) {
                $this->republished[] = $kidId;
            }
        }
    });
});

it('lists upcoming and past Days Off, only upcoming ones removable', function () {
    $current = DayOff::factory()->for($this->ava)->create(['starts_on' => '2026-11-27', 'ends_on' => '2026-11-29']);
    $upcoming = DayOff::factory()->create(['starts_on' => '2026-12-24', 'ends_on' => '2026-12-26']);
    $past = DayOff::factory()->for($this->ben)->create(['starts_on' => '2026-11-20', 'ends_on' => '2026-11-21']);

    $this->asParent()
        ->get(route('days-off.index'))
        ->assertOk()
        ->assertSee('data-test="upcoming-'.$current->id.'"', escape: false)
        ->assertSee('data-test="upcoming-'.$upcoming->id.'"', escape: false)
        ->assertSee('data-test="past-'.$past->id.'"', escape: false);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::days-off.index')
        ->call('show', $current->id)
        ->assertSeeHtml('data-test="remove"')
        ->call('show', $past->id)
        ->assertDontSeeHtml('data-test="remove"');
});

it('adds a Day Off for a kid, previews the Tasks it removes today and republishes the kid', function () {
    $parent = HouseholdParent::factory()->create();
    $avaToday = Task::factory()->for($this->ava)->create(['household_date' => '2026-11-28']);
    $benToday = Task::factory()->for($this->ben)->create(['household_date' => '2026-11-28']);

    Livewire::actingAs($parent)
        ->test('pages::days-off.index')
        ->call('openAdd')
        ->set('kidId', (string) $this->ava->id)
        ->set('startsOn', '2026-11-28')
        ->set('endsOn', '2026-11-30')
        ->set('note', 'Sick')
        ->assertSeeHtml('data-test="removes-'.$avaToday->id.'"')
        ->assertDontSeeHtml('data-test="removes-'.$benToday->id.'"')
        ->call('add')
        ->assertHasNoErrors();

    expect(DayOff::sole())
        ->kid_id->toBe($this->ava->id)
        ->note->toBe('Sick')
        ->parent_id->toBe($parent->id)
        ->and(Task::find($avaToday->id))->toBeNull()
        ->and(Task::find($benToday->id))->not->toBeNull()
        ->and($this->republished->getArrayCopy())->toBe([$this->ava->id]);
});

it('adds a household Day Off and republishes every active kid', function () {
    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::days-off.index')
        ->call('openAdd')
        ->set('kidId', '')
        ->set('startsOn', '2026-12-24')
        ->set('endsOn', '2026-12-26')
        ->call('add')
        ->assertHasNoErrors();

    expect(DayOff::sole())->kid_id->toBeNull()
        ->and($this->republished->getArrayCopy())->toBe([$this->ava->id, $this->ben->id]);
});

it('refuses a Day Off that ends before it starts or starts before today', function () {
    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::days-off.index')
        ->call('openAdd')
        ->set('startsOn', '2026-11-27')
        ->set('endsOn', '2026-11-26')
        ->call('add')
        ->assertHasErrors(['startsOn' => 'after_or_equal', 'endsOn' => 'after_or_equal']);

    expect(DayOff::count())->toBe(0);
});

it('removes an upcoming Day Off and republishes its kid', function () {
    $dayOff = DayOff::factory()->for($this->ben)->create(['starts_on' => '2026-12-01', 'ends_on' => '2026-12-02']);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::days-off.index')
        ->call('show', $dayOff->id)
        ->call('remove')
        ->assertSet('showingId', null);

    expect(DayOff::find($dayOff->id))->toBeNull()
        ->and($this->republished->getArrayCopy())->toBe([$this->ben->id]);
});

it('refuses to remove a past Day Off', function () {
    $dayOff = DayOff::factory()->for($this->ben)->create(['starts_on' => '2026-11-20', 'ends_on' => '2026-11-21']);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::days-off.index')
        ->call('show', $dayOff->id)
        ->call('remove');

    expect(DayOff::find($dayOff->id))->not->toBeNull()
        ->and($this->republished->getArrayCopy())->toBe([]);
});
