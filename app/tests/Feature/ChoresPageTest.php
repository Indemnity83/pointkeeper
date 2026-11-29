<?php

use App\Domain\ChoreSchedule;
use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Enums\SchedulePreset;
use App\Models\Chore;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Mqtt\StatePublisher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    // 08:00 on household date Wed Nov 25.
    $this->travelTo(CarbonImmutable::parse('2026-11-25 08:00', 'America/Los_Angeles'));
    $this->actingAs(HouseholdParent::factory()->create());
    $this->ava = Kid::factory()->create(['name' => 'Ava', 'sort_order' => 1]);
    $this->ben = Kid::factory()->create(['name' => 'Ben', 'sort_order' => 2]);
});

/** Binds a StatePublisher that records which Kids each change republished. */
function recordChoreRepublishes(): ArrayObject
{
    $republished = new ArrayObject;

    app()->instance(StatePublisher::class, new class($republished) implements StatePublisher
    {
        public function __construct(private ArrayObject $republished) {}

        public function publishAll(): void {}

        public function publishKids(array $kidIds): void
        {
            $this->republished[] = $kidIds;
        }
    });

    return $republished;
}

/** The form filled in for a new Each Chore, before any test's own changes. */
function newChore(array $form = []): Testable
{
    return Livewire::test('pages::chores.index')
        ->call('create')
        ->set([
            'name' => 'Feed the dogs',
            'points' => 5,
            'missedPenalty' => 2,
            'dueWindow' => DueWindow::SameDay->value,
            'assignmentMode' => AssignmentMode::Each->value,
            ...$form,
        ]);
}

it('lists the active Chores with their schedule in words, Points and kids, and the archived ones on their own', function () {
    $dishes = Chore::factory()->create(['name' => 'Dishes', 'rrule' => 'FREQ=WEEKLY;BYDAY=TU', 'points' => 7])
        ->assignKids([$this->ava, $this->ben]);
    $dogs = Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-22')->create(['name' => 'Feed the dogs'])
        ->assignKids([$this->ben, $this->ava]);
    $old = Chore::factory()->create(['name' => 'Old chore', 'archived_at' => now()]);

    $this->asParent()->get(route('chores.index'))->assertOk();

    Livewire::test('pages::chores.index')
        ->assertSeeHtml('data-test="chore-'.$dishes->id.'"')
        ->assertSeeHtml('data-test="chore-'.$dogs->id.'"')
        ->assertDontSeeHtml('data-test="chore-'.$old->id.'"')
        ->assertSee(ChoreSchedule::fromRrule('FREQ=WEEKLY;BYDAY=TU')->inWords())
        ->assertSee('7 pts')
        ->assertSee('Ava, Ben')
        ->assertSee('Ben’s up')
        ->set('show', 'archived')
        ->assertSeeHtml('data-test="chore-'.$old->id.'"')
        ->assertDontSeeHtml('data-test="chore-'.$dishes->id.'"');
});

it('creates a Chore from each schedule preset', function (array $form, string $rrule) {
    newChore(['kids' => [(string) $this->ava->id], ...$form])
        ->call('save')
        ->assertHasNoErrors();

    $chore = Chore::sole();

    expect($chore->rrule)->toBe($rrule)
        ->and($chore->points)->toBe(5)
        ->and($chore->missed_penalty)->toBe(2)
        ->and($chore->starts_on->toDateString())->toBe('2026-11-25')
        ->and($chore->kids->pluck('id')->all())->toBe([$this->ava->id]);
})->with([
    'every day' => [['preset' => SchedulePreset::EveryDay->value], 'FREQ=DAILY'],
    'weekdays' => [['preset' => SchedulePreset::Weekdays->value], 'FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR'],
    'weekly on given days' => [['preset' => SchedulePreset::Weekly->value, 'days' => ['FR', 'TU']], 'FREQ=WEEKLY;BYDAY=TU,FR'],
    'a custom RRULE' => [['preset' => SchedulePreset::Custom->value, 'rrule' => 'FREQ=MONTHLY;BYMONTHDAY=1'], 'FREQ=MONTHLY;BYMONTHDAY=1'],
]);

it('previews the next five dates of the schedule being set', function () {
    newChore(['preset' => SchedulePreset::Weekly->value, 'days' => ['TU', 'FR']])
        ->assertViewHas('upcomingDates', fn (array $dates) => array_map(fn ($date) => $date->toDateString(), $dates) === [
            '2026-11-27', '2026-12-01', '2026-12-04', '2026-12-08', '2026-12-11',
        ]);
});

it('rejects a custom RRULE that does not parse', function () {
    newChore(['preset' => SchedulePreset::Custom->value, 'rrule' => 'FREQ=FORTNIGHTLY'])
        ->assertViewHas('upcomingDates', [])
        ->call('save')
        ->assertHasErrors(['rrule']);

    expect(Chore::count())->toBe(0);
});

it('requires a day for a weekly schedule', function () {
    newChore(['preset' => SchedulePreset::Weekly->value, 'days' => []])
        ->call('save')
        ->assertHasErrors(['days' => 'required']);
});

it('persists a Rotation’s kid order as dragged, and previews who is up for the next four periods', function () {
    $publishes = recordChoreRepublishes();

    $page = newChore([
        'preset' => SchedulePreset::EveryDay->value,
        'assignmentMode' => AssignmentMode::Rotation->value,
        'rotationPeriod' => RotationPeriod::PerWeek->value,
        'rotationAnchor' => '2026-11-22',
    ])
        ->assertSeeHtml('wire:sort="reorder"')
        ->call('addToRotation', $this->ava->id)
        ->call('addToRotation', $this->ben->id)
        ->call('reorder', (string) $this->ben->id, 0)
        ->assertViewHas('turns', fn (array $turns) => array_map(fn ($turn) => $turn['kid']->id, $turns) === [
            $this->ben->id, $this->ava->id, $this->ben->id, $this->ava->id,
        ])
        ->call('save')
        ->assertHasNoErrors();

    $chore = Chore::sole();

    expect($chore->assignment_mode)->toBe(AssignmentMode::Rotation)
        ->and($chore->rotation_period)->toBe(RotationPeriod::PerWeek)
        ->and($chore->rotation_anchor->toDateString())->toBe('2026-11-22')
        ->and($chore->kids->pluck('id')->all())->toBe([$this->ben->id, $this->ava->id])
        ->and($publishes->getArrayCopy())->toBe([[$this->ben->id, $this->ava->id]]);
});

it('requires a period and an anchor for a Rotation', function () {
    newChore(['preset' => SchedulePreset::EveryDay->value, 'assignmentMode' => AssignmentMode::Rotation->value, 'rotationPeriod' => '', 'rotationAnchor' => ''])
        ->call('save')
        ->assertHasErrors(['rotationPeriod' => 'required_if', 'rotationAnchor' => 'required_if']);
});

it('opens an existing Chore with its preset recognised from the stored RRULE, and saves changes to it', function () {
    $publishes = recordChoreRepublishes();
    $chore = Chore::factory()->create(['name' => 'Dishes', 'rrule' => 'FREQ=WEEKLY;BYDAY=TU,SA'])
        ->assignKids([$this->ava]);

    Livewire::test('pages::chores.index')
        ->call('edit', $chore->id)
        ->assertSet('name', 'Dishes')
        ->assertSet('preset', SchedulePreset::Weekly->value)
        ->assertSet('days', ['TU', 'SA'])
        ->assertSet('kids', [(string) $this->ava->id])
        ->set('preset', SchedulePreset::Weekdays->value)
        ->set('kids', [(string) $this->ben->id])
        ->call('save')
        ->assertHasNoErrors();

    $chore->refresh();

    expect($chore->rrule)->toBe('FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR')
        ->and($chore->starts_on->toDateString())->toBe('2026-01-01')
        ->and($chore->kids->pluck('id')->all())->toBe([$this->ben->id])
        ->and($publishes->getArrayCopy())->toBe([[$this->ava->id, $this->ben->id]]);
});

it('opens a custom RRULE as Custom, with the rule to edit', function () {
    $chore = Chore::factory()->create(['rrule' => 'FREQ=DAILY;INTERVAL=2']);

    Livewire::test('pages::chores.index')
        ->call('edit', $chore->id)
        ->assertSet('preset', SchedulePreset::Custom->value)
        ->assertSet('rrule', 'FREQ=DAILY;INTERVAL=2');
});

it('archives a Chore and unarchives it, republishing its kids', function () {
    $publishes = recordChoreRepublishes();
    $chore = Chore::factory()->create()->assignKids([$this->ava]);

    $page = Livewire::test('pages::chores.index')
        ->call('edit', $chore->id)
        ->call('archive');

    expect($chore->refresh()->archived_at)->not->toBeNull();

    $page->call('edit', $chore->id)->call('unarchive');

    expect($chore->refresh()->archived_at)->toBeNull()
        ->and($publishes->getArrayCopy())->toBe([[$this->ava->id], [$this->ava->id]]);
});
