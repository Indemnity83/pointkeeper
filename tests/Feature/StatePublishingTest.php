<?php

use App\Domain\Ledger;
use App\Enums\BountyStatus;
use App\Enums\LedgerReason;
use App\Enums\RotationPeriod;
use App\Enums\TaskStatus;
use App\Models\Bounty;
use App\Models\Chore;
use App\Models\DayOff;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\Task;
use App\Mqtt\MqttGateway;
use App\Mqtt\OneShotGateway;
use App\Mqtt\RecordingGateway;
use App\Mqtt\StatePublisher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    // 08:00 on household date Nov 28.
    $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00', 'America/Los_Angeles'));

    $this->mqtt = new RecordingGateway;
    $this->app->instance(MqttGateway::class, $this->mqtt);

    $this->ben = Kid::factory()->create(['name' => 'Ben', 'color' => '#4f46e5', 'avatar' => '🦖']);
});

it('publishes a kid’s balance as state and the spec’s attributes, retained', function () {
    $this->ben->update(['sort_order' => 3]);
    app(Ledger::class)->post($this->ben, LedgerReason::Adjustment, 42);
    $feed = Chore::factory()->create(['name' => 'Feed the dogs', 'points' => 5]);
    $task = Task::factory()->create([
        'kid_id' => $this->ben->id,
        'chore_id' => $feed->id,
        'household_date' => '2026-11-28',
        'points' => 5,
        'due_at' => CarbonImmutable::parse('2026-11-29 03:00', 'America/Los_Angeles')->utc(),
    ]);

    app(StatePublisher::class)->publishKids([$this->ben->id]);

    expect($this->mqtt->published['pointkeeper/kid/ben/state'])->toBe('42')
        ->and($this->mqtt->retained['pointkeeper/kid/ben/state'])->toBeTrue()
        ->and($this->mqtt->retained['pointkeeper/kid/ben/attributes'])->toBeTrue()
        ->and($this->mqtt->json('pointkeeper/kid/ben/attributes'))->toBe([
            'kid' => 'ben',
            'name' => 'Ben',
            'color' => '#4f46e5',
            'avatar' => '🦖',
            'order' => 3,
            'points' => 42,
            'date' => '2026-11-28',
            'day_off' => false,
            'tasks' => [[
                'id' => $task->id,
                'chore' => 'Feed the dogs',
                'points' => 5,
                'status' => 'open',
                'due' => '2026-11-29T03:00:00-08:00',
                'carried' => false,
            ]],
        ]);
});

it('announces each kid sensor to Home Assistant with a retained discovery config', function () {
    app(StatePublisher::class)->publishAll();

    expect($this->mqtt->retained['homeassistant/sensor/pointkeeper_ben/config'])->toBeTrue()
        ->and($this->mqtt->json('homeassistant/sensor/pointkeeper_ben/config'))->toMatchArray([
            'unique_id' => 'pointkeeper_ben',
            'default_entity_id' => 'sensor.pointkeeper_ben',
            'state_topic' => 'pointkeeper/kid/ben/state',
            'json_attributes_topic' => 'pointkeeper/kid/ben/attributes',
            'availability_topic' => 'pointkeeper/status',
            'unit_of_measurement' => 'pts',
            'device' => ['identifiers' => ['pointkeeper'], 'name' => 'Pointkeeper', 'manufacturer' => 'Pointkeeper'],
        ]);
});

it('removes an archived kid’s sensor with an empty retained config and publishes none of its state', function () {
    $this->ben->update(['archived_at' => now()]);

    app(StatePublisher::class)->publishAll();

    expect($this->mqtt->published['homeassistant/sensor/pointkeeper_ben/config'])->toBe('')
        ->and($this->mqtt->retained['homeassistant/sensor/pointkeeper_ben/config'])->toBeTrue()
        ->and($this->mqtt->published)->not->toHaveKey('pointkeeper/kid/ben/attributes');
});

it('publishes the household sensor with the spec’s attributes, retained', function () {
    HouseholdSettings::current()->update(['perfect_day_bonus' => 5]);
    $ava = Kid::factory()->create(['name' => 'Ava', 'sort_order' => 0]);
    // Weeks start Sunday: Nov 22–28 is Ava's turn, Nov 29–Dec 5 Ben's.
    Chore::factory()->rotation(RotationPeriod::PerWeek, '2026-11-22')->create(['name' => 'Feed the dogs'])
        ->assignKids([$ava, $this->ben]);
    $bounty = Bounty::factory()->create(['name' => 'Wash the car', 'points' => 50, 'expires_on' => '2026-12-01']);
    Bounty::factory()->create(['status' => BountyStatus::Cancelled]);

    app(StatePublisher::class)->publishAll();

    expect($this->mqtt->retained['pointkeeper/household/attributes'])->toBeTrue()
        ->and($this->mqtt->json('pointkeeper/household/attributes'))->toBe([
            'date' => '2026-11-28',
            'perfect_day_bonus' => 5,
            'bounties' => [['id' => $bounty->id, 'name' => 'Wash the car', 'points' => 50, 'expires' => '2026-12-01']],
            'rotations' => [['chore' => 'Feed the dogs', 'period' => 'per_week', 'current' => 'ava', 'next' => 'ben']],
        ])
        ->and($this->mqtt->json('homeassistant/sensor/pointkeeper_household/config'))->toMatchArray([
            'unique_id' => 'pointkeeper_household',
            'default_entity_id' => 'sensor.pointkeeper_household',
            'state_topic' => 'pointkeeper/household/state',
            'json_attributes_topic' => 'pointkeeper/household/attributes',
            'availability_topic' => 'pointkeeper/status',
        ]);
});

it('names who is up on a per-occurrence Rotation at its occurrence today, or its next, and after it', function (string $rrule, string $anchor, bool $benOff, array $expected) {
    $ava = Kid::factory()->create(['name' => 'Ava']);
    Chore::factory()->rotation(RotationPeriod::PerOccurrence, $anchor)->create(['rrule' => $rrule, 'starts_on' => $anchor])
        ->assignKids([$ava, $this->ben]);
    if ($benOff) {
        DayOff::factory()->create(['kid_id' => $this->ben->id, 'starts_on' => '2026-11-28', 'ends_on' => '2026-11-28']);
    }

    app(StatePublisher::class)->publishAll();

    $rotation = $this->mqtt->json('pointkeeper/household/attributes')['rotations'][0];
    expect([$rotation['period'], $rotation['current'], $rotation['next']])->toBe(['per_occurrence', ...$expected]);
})->with([
    // Daily from Nov 27: Ava, Ben (today), Ava.
    'occurs today' => ['FREQ=DAILY', '2026-11-27', false, ['ben', 'ava']],
    'up kid on a Day Off today' => ['FREQ=DAILY', '2026-11-27', true, ['ava', 'ava']],
    // Mondays from Nov 23: Ava, Ben (Nov 30, next after today), Ava.
    'not today' => ['FREQ=WEEKLY;BYDAY=MO', '2026-11-23', false, ['ben', 'ava']],
]);

it('counts the open Tasks across kids as the household state', function () {
    $ava = Kid::factory()->create();
    $gone = Kid::factory()->create(['archived_at' => now()]);
    $task = fn (Kid $kid, string $date, TaskStatus $status) => Task::factory()->create([
        'kid_id' => $kid->id, 'household_date' => $date, 'status' => $status,
    ]);
    $task($this->ben, '2026-11-28', TaskStatus::Open);
    $task($this->ben, '2026-11-27', TaskStatus::Open); // carried
    $task($this->ben, '2026-11-28', TaskStatus::Completed);
    $task($ava, '2026-11-28', TaskStatus::Open);
    $task($gone, '2026-11-28', TaskStatus::Open);

    app(StatePublisher::class)->publishKids([$ava->id]);

    expect($this->mqtt->published['pointkeeper/household/state'])->toBe('3')
        ->and($this->mqtt->retained['pointkeeper/household/state'])->toBeTrue();
});

it('publishes from the web through a one-shot connection, logging a broker failure instead of raising it', function () {
    config(['mqtt.host' => '127.0.0.1', 'mqtt.port' => 1]); // nothing listens there
    $this->app->forgetInstance(MqttGateway::class);
    Log::spy();

    app(StatePublisher::class)->publishKids([$this->ben->id]);

    expect(app(MqttGateway::class))->toBeInstanceOf(OneShotGateway::class);
    // One failed connect, not one per topic: an unreachable broker must not stall the request.
    Log::shouldHaveReceived('warning')->once();
});

it('lists today’s open and completed Tasks and earlier open ones as carried', function () {
    $task = fn (string $date, TaskStatus $status) => Task::factory()->create([
        'kid_id' => $this->ben->id, 'household_date' => $date, 'status' => $status,
    ])->id;

    $carried = $task('2026-11-26', TaskStatus::Open);
    $task('2026-11-27', TaskStatus::Completed);
    $task('2026-11-27', TaskStatus::Missed);
    $open = $task('2026-11-28', TaskStatus::Open);
    $completed = $task('2026-11-28', TaskStatus::Completed);
    $task('2026-11-29', TaskStatus::Open);

    app(StatePublisher::class)->publishKids([$this->ben->id]);

    $tasks = collect($this->mqtt->json('pointkeeper/kid/ben/attributes')['tasks']);
    expect($tasks->pluck('carried', 'id')->all())->toBe([$carried => true, $open => false, $completed => false])
        ->and($tasks->pluck('status', 'id')->all())->toBe([$carried => 'open', $open => 'open', $completed => 'completed']);
});

it('says whether the kid is on a Day Off, their own or the household’s', function (?bool $household, bool $off) {
    if ($household !== null) {
        DayOff::factory()->create([
            'kid_id' => $household ? null : $this->ben->id,
            'starts_on' => '2026-11-27',
            'ends_on' => '2026-11-28',
        ]);
    }

    app(StatePublisher::class)->publishKids([$this->ben->id]);

    expect($this->mqtt->json('pointkeeper/kid/ben/attributes')['day_off'])->toBe($off);
})->with([
    'no Day Off' => [null, false],
    'own Day Off' => [false, true],
    'household Day Off' => [true, true],
]);
