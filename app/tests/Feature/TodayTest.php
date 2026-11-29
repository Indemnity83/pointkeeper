<?php

use App\Domain\Ledger;
use App\Enums\LedgerReason;
use App\Enums\TaskStatus;
use App\Models\Chore;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;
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
    $this->ben = Kid::factory()->create(['name' => 'Ben']);
});

/** A Task of the named Chore for a Kid on a household date. */
function taskFor(Kid $kid, string $chore, string $date, array $attributes = []): Task
{
    return Task::factory()->create([
        'kid_id' => $kid->id,
        'chore_id' => Chore::factory()->create(['name' => $chore])->id,
        'household_date' => $date,
        'due_at' => CarbonImmutable::parse($date, 'UTC')->addDay()->setTime(11, 0),
        ...$attributes,
    ]);
}

/** Binds a StatePublisher that records which Kids each change republished. */
function recordRepublishes(): ArrayObject
{
    $republished = new ArrayObject;

    app()->instance(StatePublisher::class, new class($republished) implements StatePublisher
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

    return $republished;
}

it('shows each kid with today’s Tasks, carried ones marked', function () {
    $today = taskFor($this->ben, 'Feed the dogs', '2026-11-28');
    $carried = taskFor($this->ben, 'Clean room', '2026-11-27', ['due_at' => '2026-11-30 11:00:00']);
    $done = taskFor($this->ben, 'Old dishes', '2026-11-27', ['status' => TaskStatus::Completed]);

    $html = $this->asParent()
        ->get(route('today'))
        ->assertOk()
        ->assertSee('data-test="kid-'.$this->ben->id.'"', escape: false)
        ->getContent();

    expect($html)
        ->toMatch('/data-test="task-'.$today->id.'"(?![^>]*data-carried)[^>]*>/')
        ->toMatch('/data-test="task-'.$carried->id.'"[^>]*data-carried/')
        ->not->toContain('data-test="task-'.$done->id.'"');
});

it('lists the last seven household dates’ Tasks under Recent days', function () {
    $inside = taskFor($this->ben, 'Feed the dogs', '2026-11-21');
    $outside = taskFor($this->ben, 'Dishes', '2026-11-20');

    $this->asParent()
        ->get(route('today'))
        ->assertOk()
        ->assertSee('data-test="recent-'.$inside->id.'"', escape: false)
        ->assertDontSee('data-test="recent-'.$outside->id.'"', escape: false);
});

it('completes a Task on a kid’s behalf and republishes the kid', function () {
    $republished = recordRepublishes();
    $task = taskFor($this->ben, 'Feed the dogs', '2026-11-28', ['points' => 5]);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::today')
        ->assertSeeHtml('wire:click.stop="complete('.$task->id.')"')
        ->call('complete', $task->id)
        ->assertDontSeeHtml('wire:click.stop="complete('.$task->id.')"');

    expect($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($this->ben->balance())->toBe(5)
        ->and($republished->getArrayCopy())->toBe([$this->ben->id]);
});

it('refuses to complete a Missed Task from the page and republishes nothing', function () {
    $republished = recordRepublishes();
    $task = taskFor($this->ben, 'Feed the dogs', '2026-11-27', ['status' => TaskStatus::Missed, 'points' => 5]);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::today')
        ->call('complete', $task->id);

    expect($task->fresh()->status)->toBe(TaskStatus::Missed)
        ->and($this->ben->balance())->toBe(0)
        ->and($republished->getArrayCopy())->toBe([]);
});

it('corrects a recent day’s Task with a note, records the parent and republishes the kid', function () {
    $republished = recordRepublishes();
    $parent = HouseholdParent::factory()->create();
    $task = taskFor($this->ben, 'Feed the dogs', '2026-11-27', ['status' => TaskStatus::Missed, 'points' => 5, 'missed_penalty' => 2]);
    app(Ledger::class)->post($this->ben, LedgerReason::MissedPenalty, -2, taskId: $task->id);

    Livewire::actingAs($parent)
        ->test('pages::today')
        ->call('openCorrection', $task->id)
        ->assertSet('outcome', TaskStatus::Completed->value)
        ->assertSeeHtml('wire:submit="correct"')
        ->set('note', 'She did it before school')
        ->call('correct')
        ->assertHasNoErrors()
        ->assertSet('correctingId', null);

    // The Correction makes Nov 27 a Perfect Day, so the Bonus (5) lands too.
    $correction = LedgerEntry::query()->where('reason', LedgerReason::Correction)->sole();
    expect($task->fresh()->status)->toBe(TaskStatus::Completed)
        ->and($this->ben->balance())->toBe(10)
        ->and(LedgerEntry::query()->where('reason', LedgerReason::PerfectDay)->sole())->points->toBe(5)
        ->and($correction)->points->toBe(7)->parent_id->toBe($parent->id)->note->toBe('She did it before school')
        ->and($republished->getArrayCopy())->toBe([$this->ben->id]);
});

it('explains a Correction’s Points effect before it is made', function () {
    $task = taskFor($this->ben, 'Feed the dogs', '2026-11-28', ['points' => 5, 'missed_penalty' => 2]);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::today')
        ->call('openCorrection', $task->id)
        ->set('outcome', TaskStatus::Missed->value)
        ->assertViewHas('correctionEffect', fn (string $sentence) => str_contains($sentence, '2 points') && str_contains($sentence, '-2'));
});

it('refuses a Correction to the Task’s own outcome', function () {
    $task = taskFor($this->ben, 'Feed the dogs', '2026-11-28', ['status' => TaskStatus::Completed]);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::today')
        ->call('openCorrection', $task->id)
        ->set('outcome', TaskStatus::Completed->value)
        ->call('correct')
        ->assertHasErrors(['outcome' => 'in']);

    expect(LedgerEntry::query()->count())->toBe(0);
});

it('opens only Tasks the page shows', function () {
    $old = taskFor($this->ben, 'Feed the dogs', '2026-11-01', ['status' => TaskStatus::Completed]);

    Livewire::actingAs(HouseholdParent::factory()->create())
        ->test('pages::today')
        ->call('openCorrection', $old->id)
        ->assertNotFound();
});
