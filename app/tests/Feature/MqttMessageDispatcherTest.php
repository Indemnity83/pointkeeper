<?php

use App\Enums\BountyStatus;
use App\Enums\TaskStatus;
use App\Models\Bounty;
use App\Models\Kid;
use App\Models\LedgerEntry;
use App\Models\Task;
use App\Mqtt\MessageDispatcher;
use App\Mqtt\StatePublisher;
use App\Mqtt\Topics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-30 12:00', 'UTC'));

    $this->publisher = new class implements StatePublisher
    {
        public int $everything = 0;

        /** @var list<list<int>> */
        public array $kids = [];

        public function publishAll(): void
        {
            $this->everything++;
        }

        public function publishKids(array $kidIds): void
        {
            $this->kids[] = $kidIds;
        }
    };
    $this->app->instance(StatePublisher::class, $this->publisher);

    $this->dispatch = fn (string $topic, string $message = '{}') => app(MessageDispatcher::class)->dispatch($topic, $message);
});

it('republishes everything when Home Assistant announces it is online', function (string $message, int $republished) {
    app(MessageDispatcher::class)->dispatch(Topics::HA_STATUS, $message);

    expect($this->publisher->everything)->toBe($republished);
})->with([
    'birth message' => ['online', 1],
    'will message' => ['offline', 0],
]);

it('completes a Task on its complete command and republishes its Kid', function () {
    $task = Task::factory()->create(['points' => 5]);

    ($this->dispatch)("pointkeeper/task/{$task->id}/complete");

    expect($task->refresh()->status)->toBe(TaskStatus::Completed)
        ->and($task->kid->balance())->toBe(5)
        ->and($this->publisher->kids)->toBe([[$task->kid_id]]);
});

it('earns a Task’s Points once when its complete command is redelivered', function () {
    $task = Task::factory()->create(['points' => 5]);

    ($this->dispatch)("pointkeeper/task/{$task->id}/complete");
    ($this->dispatch)("pointkeeper/task/{$task->id}/complete");

    expect($task->kid->balance())->toBe(5)
        ->and($task->ledgerEntries()->count())->toBe(1);
});

it('un-completes a Task on its uncomplete command and republishes its Kid', function () {
    $task = Task::factory()->create(['points' => 5]);
    ($this->dispatch)("pointkeeper/task/{$task->id}/complete");

    ($this->dispatch)("pointkeeper/task/{$task->id}/uncomplete");
    ($this->dispatch)("pointkeeper/task/{$task->id}/uncomplete");

    expect($task->refresh()->status)->toBe(TaskStatus::Open)
        ->and($task->kid->balance())->toBe(0)
        ->and($task->ledgerEntries()->count())->toBe(2)
        ->and(end($this->publisher->kids))->toBe([$task->kid_id]);
});

it('gives a Bounty to the Kid its complete command names and republishes that Kid', function () {
    $bounty = Bounty::factory()->create(['points' => 50]);
    $ben = Kid::factory()->create(['name' => 'Ben']);

    ($this->dispatch)("pointkeeper/bounty/{$bounty->id}/complete", '{"kid":"ben"}');

    expect($bounty->refresh()->status)->toBe(BountyStatus::Taken)
        ->and($ben->balance())->toBe(50)
        ->and($this->publisher->kids)->toBe([[$ben->id]]);
});

it('gives a Bounty to the first Kid to claim it and refuses the second', function () {
    $bounty = Bounty::factory()->create(['points' => 50]);
    $ben = Kid::factory()->create(['name' => 'Ben']);
    $ava = Kid::factory()->create(['name' => 'Ava']);

    ($this->dispatch)("pointkeeper/bounty/{$bounty->id}/complete", '{"kid":"ben"}');
    ($this->dispatch)("pointkeeper/bounty/{$bounty->id}/complete", '{"kid":"ava"}');

    expect($bounty->refresh()->taken_by)->toBe($ben->id)
        ->and($ben->balance())->toBe(50)
        ->and($ava->balance())->toBe(0);
});

it('logs and ignores a command it cannot carry out', function (string $topic, string $payload) {
    Kid::factory()->create(['name' => 'Ben']);
    Log::spy();

    ($this->dispatch)($topic, $payload);

    Log::shouldHaveReceived('info')->once()->withArgs(fn (string $line) => str_contains($line, $topic));
    expect($this->publisher->kids)->toBe([])
        ->and(LedgerEntry::count())->toBe(0);
})->with([
    'an unknown Task' => fn () => ['pointkeeper/task/999/complete', '{}'],
    'an unknown Task action' => fn () => ['pointkeeper/task/'.Task::factory()->create()->id.'/finish', '{}'],
    'a Missed Task' => fn () => ['pointkeeper/task/'.Task::factory()->create(['status' => TaskStatus::Missed])->id.'/complete', '{}'],
    'an un-complete after the Due Window' => fn () => ['pointkeeper/task/'.Task::factory()->create(['status' => TaskStatus::Completed, 'due_at' => '2026-11-30 11:00'])->id.'/uncomplete', '{}'],
    'an unknown Bounty' => fn () => ['pointkeeper/bounty/999/complete', '{"kid":"ben"}'],
    'an unknown Kid' => fn () => ['pointkeeper/bounty/'.Bounty::factory()->create()->id.'/complete', '{"kid":"zed"}'],
    'an archived Kid' => fn () => ['pointkeeper/bounty/'.Bounty::factory()->create()->id.'/complete', '{"kid":"'.Kid::factory()->create(['archived_at' => now()])->slug.'"}'],
    'a payload naming no Kid' => fn () => ['pointkeeper/bounty/'.Bounty::factory()->create()->id.'/complete', '{}'],
    'a payload that is not JSON' => fn () => ['pointkeeper/bounty/'.Bounty::factory()->create()->id.'/complete', 'ben'],
    'a JSON payload that is not an object' => fn () => ['pointkeeper/bounty/'.Bounty::factory()->create()->id.'/complete', '"ben"'],
    'an expired Bounty' => fn () => ['pointkeeper/bounty/'.Bounty::factory()->create(['status' => BountyStatus::Expired])->id.'/complete', '{"kid":"ben"}'],
    'a cancelled Bounty' => fn () => ['pointkeeper/bounty/'.Bounty::factory()->create(['status' => BountyStatus::Cancelled])->id.'/complete', '{"kid":"ben"}'],
    'an unknown topic' => fn () => ['pointkeeper/kid/ben/state', '5'],
]);
