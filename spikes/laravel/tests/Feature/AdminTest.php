<?php

use App\Domain\RolloverRunner;
use App\Enums\TaskStatus;
use App\Filament\Resources\Chores\Pages\CreateChore;
use App\Filament\Resources\Chores\Pages\EditChore;
use App\Filament\Resources\Kids\Pages\EditKid;
use App\Filament\Resources\Tasks\Pages\ManageTasks;
use App\Models\Chore;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(User::first());
    travelToLocal('2026-11-28 08:00');
    app(RolloverRunner::class)->catchUp();
});

it('renders the admin pages', function () {
    foreach (['/admin', '/admin/chores', '/admin/chores/create', '/admin/tasks', '/admin/kids', '/admin/kids/2/edit', '/admin/chores/3/edit'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('creates a weekly chore from the preset', function () {
    $undo = Repeater::fake();
    Livewire::test(CreateChore::class)
        ->fillForm(['name' => 'Water plants', 'points' => 2, 'preset' => 'weekly'])
        ->fillForm(['weekly_days' => ['SA', 'SU'], 'assignment_mode' => 'rotation', 'rotation_period' => 'per_occurrence',
            'kid_ids' => [['id' => '1'], ['id' => '2']]])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Chore::where('name', 'Water plants')->sole())
        ->rrule->toBe('FREQ=WEEKLY;BYDAY=SA,SU')
        ->kidIds()->toBe([1, 2]);
    $undo();
});

it('applies a Correction from the task list', function () {
    $task = Task::whereRelation('chore', 'name', 'Feed the dogs')->sole();
    Livewire::test(ManageTasks::class)
        ->callTableAction('complete', $task)
        ->callTableAction('correct', $task, ['note' => 'dogs were not fed']);

    expect($task->fresh()->status)->toBe(TaskStatus::Missed)
        ->and($task->kid->balance())->toBe(-2);
    Livewire::test(EditKid::class, ['record' => $task->kid_id])->assertOk();
});
