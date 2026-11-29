<?php

use App\Models\Heartbeat;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function utcInstant(string $utc): CarbonImmutable
{
    return CarbonImmutable::parse($utc, 'UTC');
}

it('extends one span while the listener beats every tick, and starts a new one after downtime', function () {
    Heartbeat::beat(utcInstant('2026-11-23 16:00:00'));
    Heartbeat::beat(utcInstant('2026-11-23 16:00:30'));
    Heartbeat::beat(utcInstant('2026-11-23 16:01:00'));
    Heartbeat::beat(utcInstant('2026-11-26 17:00:00'));

    expect(Heartbeat::count())->toBe(2)
        ->and(Heartbeat::oldest('started_at')->first()->beat_at->eq(utcInstant('2026-11-23 16:01:00')))->toBeTrue();
});

it('knows whether the listener was alive at any moment in a span of time', function (string $from, string $to, bool $alive) {
    Heartbeat::beat(utcInstant('2026-11-23 16:00:00'));
    Heartbeat::beat(utcInstant('2026-11-23 16:01:00'));

    expect(Heartbeat::aliveBetween(utcInstant($from), utcInstant($to)))->toBe($alive);
})->with([
    'covering the span' => ['2026-11-23 11:00:00', '2026-11-24 11:00:00', true],
    'ending at the first beat' => ['2026-11-23 11:00:00', '2026-11-23 16:00:00', false],
    'starting at the last beat' => ['2026-11-23 16:01:00', '2026-11-24 11:00:00', true],
    'after the last beat' => ['2026-11-23 16:02:00', '2026-11-24 11:00:00', false],
]);
