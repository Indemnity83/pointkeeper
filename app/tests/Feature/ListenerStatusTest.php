<?php

use App\Models\Heartbeat;
use App\Models\Rollover;
use App\Mqtt\ListenerStatus;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->connectedFile = tempnam(sys_get_temp_dir(), 'pointkeeper-connected-');
    unlink($this->connectedFile);
    config(['mqtt.listener.connected_file' => $this->connectedFile]);
    $this->travelTo(CarbonImmutable::parse('2026-11-28 16:00', 'UTC'));
});

afterEach(fn () => @unlink($this->connectedFile));

it('is not connected when the listener has left no connected marker', function () {
    expect(app(ListenerStatus::class)->connected())->toBeFalse();
});

it('is connected while the listener keeps its marker fresh', function () {
    touch($this->connectedFile, now()->subSeconds(30)->getTimestamp());

    expect(app(ListenerStatus::class)->connected())->toBeTrue();
});

it('is not connected once the marker goes stale, as after a killed listener', function () {
    touch($this->connectedFile, now()->subSeconds(91)->getTimestamp());

    expect(app(ListenerStatus::class)->connected())->toBeFalse();
});

it('reports the latest heartbeat and the latest Rollover processed', function () {
    Heartbeat::create(['started_at' => '2026-11-27 09:00', 'beat_at' => '2026-11-27 10:00']);
    Heartbeat::create(['started_at' => '2026-11-28 12:00', 'beat_at' => '2026-11-28 15:59:30']);
    Rollover::create(['household_date' => CarbonImmutable::parse('2026-11-27', 'UTC'), 'processed_at' => '2026-11-27 11:00']);
    Rollover::create(['household_date' => CarbonImmutable::parse('2026-11-28', 'UTC'), 'processed_at' => '2026-11-28 11:00:05']);

    $status = app(ListenerStatus::class);

    expect($status->lastHeartbeat()->toIso8601String())->toBe('2026-11-28T15:59:30+00:00')
        ->and($status->lastRollover()->household_date->toDateString())->toBe('2026-11-28');
});

it('reports nothing before the listener has ever run', function () {
    $status = app(ListenerStatus::class);

    expect($status->lastHeartbeat())->toBeNull()
        ->and($status->lastRollover())->toBeNull();
});
