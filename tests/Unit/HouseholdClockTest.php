<?php

use App\Domain\HouseholdClock;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->clock = new HouseholdClock('America/Los_Angeles', '03:00'));

afterEach(fn () => CarbonImmutable::setTestNow());

it('starts a household date at Rollover, not at midnight', function (string $local, string $date) {
    $instant = CarbonImmutable::parse($local, 'America/Los_Angeles');

    expect($this->clock->dateFor($instant)->format('Y-m-d'))->toBe($date);
})->with([
    'one minute before Rollover' => ['2026-11-28 02:59', '2026-11-27'],
    'at Rollover' => ['2026-11-28 03:00', '2026-11-28'],
    'just after midnight' => ['2026-11-28 00:01', '2026-11-27'],
    'late evening' => ['2026-11-28 23:59', '2026-11-28'],
    'before Rollover on the morning DST starts' => ['2026-03-08 01:59', '2026-03-07'],
    'at Rollover on the morning DST starts' => ['2026-03-08 03:00', '2026-03-08'],
    'before Rollover on the morning DST ends' => ['2026-11-01 02:59', '2026-10-31'],
]);

it('opens a household date at its Rollover instant in UTC', function () {
    expect($this->clock->rolloverInstant(HouseholdClock::date('2026-11-28'))->toIso8601String())
        ->toBe('2026-11-28T11:00:00+00:00');
});

it('makes the household date before DST starts 23 hours long', function () {
    $start = $this->clock->rolloverInstant(HouseholdClock::date('2026-03-07'));
    $end = $this->clock->rolloverInstant(HouseholdClock::date('2026-03-08'));

    expect($start->toIso8601String())->toBe('2026-03-07T11:00:00+00:00')
        ->and($end->toIso8601String())->toBe('2026-03-08T10:00:00+00:00')
        ->and($start->diffInHours($end))->toEqual(23.0);
});

it('makes the household date before DST ends 25 hours long', function () {
    $start = $this->clock->rolloverInstant(HouseholdClock::date('2026-10-31'));
    $end = $this->clock->rolloverInstant(HouseholdClock::date('2026-11-01'));

    expect($start->toIso8601String())->toBe('2026-10-31T10:00:00+00:00')
        ->and($end->toIso8601String())->toBe('2026-11-01T11:00:00+00:00')
        ->and($start->diffInHours($end))->toEqual(25.0);
});

it('keeps today on the household date after 16:00 PST, when UTC is already tomorrow', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-28 16:30', 'America/Los_Angeles'));

    expect($this->clock->today()->toIso8601String())->toBe('2026-11-28T00:00:00+00:00');
});
