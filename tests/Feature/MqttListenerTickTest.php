<?php

use App\Models\Heartbeat;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\Rollover;
use App\Mqtt\Listener;
use App\Mqtt\StatePublisher;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);

    $this->heartbeatFile = storage_path('framework/testing/listener-tick.heartbeat');
    @mkdir(dirname($this->heartbeatFile), recursive: true);
    @unlink($this->heartbeatFile);
    config(['mqtt.listener.heartbeat_file' => $this->heartbeatFile]);

    $this->publisher = new class implements StatePublisher
    {
        /** @var list<list<int>> */
        public array $kidBatches = [];

        public int $everything = 0;

        public function publishAll(): void
        {
            $this->everything++;
        }

        public function publishKids(array $kidIds): void
        {
            $this->kidBatches[] = $kidIds;
        }
    };
    $this->app->instance(StatePublisher::class, $this->publisher);
});

afterEach(fn () => @unlink($this->heartbeatFile));

function tickListenerAt(string $local): void
{
    test()->travelTo(CarbonImmutable::parse($local, 'America/Los_Angeles'));
    app(Listener::class)->tick();
}

it('beats the heartbeat, touches the healthcheck file and catches up Rollover on each tick', function () {
    tickListenerAt('2026-11-23 08:00');

    expect(Heartbeat::count())->toBe(1)
        ->and(file_exists($this->heartbeatFile))->toBeTrue()
        ->and(Rollover::query()->whereDate('household_date', '2026-11-23')->exists())->toBeTrue();
});

it('republishes everything after a Rollover, even one that changed no Kid, and nothing on a quiet tick', function () {
    Kid::factory()->create();

    tickListenerAt('2026-11-23 08:00');    // first boot: Rollover for Nov 23, no Chores
    tickListenerAt('2026-11-23 08:00:30'); // quiet
    tickListenerAt('2026-11-24 03:05');    // Rollover for Nov 24: a new household date, no Kid changed

    expect($this->publisher->everything)->toBe(2)
        ->and($this->publisher->kidBatches)->toBe([]);
});
