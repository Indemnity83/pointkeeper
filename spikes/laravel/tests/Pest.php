<?php

use App\Domain\HouseholdClock;
use App\Models\Chore;
use App\Models\Kid;
use App\Mqtt\MqttGateway;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

function d(string $ymd): CarbonImmutable
{
    return HouseholdClock::date($ymd);
}

/** Freeze "now" at a local household wall-clock time. */
function travelToLocal(string $localDateTime): void
{
    CarbonImmutable::setTestNow(CarbonImmutable::parse($localDateTime, config('choreops.timezone'))->utc());
}

function mqtt(): MqttGateway
{
    return app(MqttGateway::class);
}

function kids(): array
{
    return [Kid::create(['slug' => 'ava', 'name' => 'Ava']), Kid::create(['slug' => 'ben', 'name' => 'Ben'])];
}

function chore(array $attrs): Chore
{
    return Chore::create($attrs + [
        'name' => 'Chore', 'points' => 1, 'missed_penalty' => 0, 'rrule' => 'FREQ=DAILY',
        'starts_on' => '2026-11-01', 'due_window' => 'same_day', 'assignment_mode' => 'each',
    ]);
}
