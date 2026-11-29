<?php

use App\Domain\HouseholdClock;
use App\Models\HouseholdSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

it('runs the household clock on the stored timezone and Rollover time', function () {
    HouseholdSettings::current()->update(['timezone' => 'Europe/London', 'rollover_time' => '05:30']);

    $clock = app(HouseholdClock::class);

    expect($clock->rolloverInstant(HouseholdClock::date('2026-07-01'))->toIso8601String())
        ->toBe('2026-07-01T04:30:00+00:00');
});

it('starts with a 03:00 Rollover', function () {
    expect(HouseholdSettings::current()->rollover_time)->toBe('03:00');
});

function validateSettings(array $overrides): Illuminate\Validation\Validator
{
    return Validator::make([...HouseholdSettings::defaults(), ...$overrides], HouseholdSettings::rules());
}

it('accepts a Rollover time from 03:00 to 23:59', function (string $time) {
    expect(validateSettings(['rollover_time' => $time])->passes())->toBeTrue();
})->with(['03:00', '03:01', '12:00', '23:59']);

it('refuses a Rollover time before 03:00, which can fall in a DST gap', function (string $time) {
    expect(validateSettings(['rollover_time' => $time])->errors()->keys())->toBe(['rollover_time']);
})->with(['00:00', '02:00', '02:30', '02:59']);

it('refuses a Rollover time that is not HH:MM', function (string $time) {
    expect(validateSettings(['rollover_time' => $time])->errors()->keys())->toBe(['rollover_time']);
})->with(['3:00', '24:00', '03:00:00', 'noon', '']);

it('refuses a timezone that does not exist', function () {
    expect(validateSettings(['timezone' => 'Mars/Olympus_Mons'])->errors()->keys())->toBe(['timezone']);
});

it('refuses an amount that is not a whole number, or a Conversion Rate of zero', function (string $field, mixed $value) {
    expect(validateSettings([$field => $value])->errors()->keys())->toBe([$field]);
})->with([
    ['conversion_rate', 0],
    ['conversion_rate', 2.5],
    ['cash_out_minimum', -1],
    ['cash_out_minimum', 'five'],
    ['perfect_day_bonus', -1],
]);

it('allows no Perfect Day Bonus or no Cash-out minimum', function (string $field) {
    expect(validateSettings([$field => 0])->passes())->toBeTrue();
})->with(['perfect_day_bonus', 'cash_out_minimum']);

describe('the default timezone', function () {
    beforeEach(fn () => $this->tz = getenv('TZ'));

    afterEach(fn () => putenv($this->tz === false ? 'TZ' : 'TZ='.$this->tz));

    it('comes from the TZ the container runs with', function () {
        putenv('TZ=America/Los_Angeles');

        expect(HouseholdSettings::current()->timezone)->toBe('America/Los_Angeles');
    });

    it('is UTC when TZ is unset or not a timezone', function (?string $tz) {
        putenv($tz === null ? 'TZ' : 'TZ='.$tz);

        expect(HouseholdSettings::current()->timezone)->toBe('UTC');
    })->with(['unset' => [null], 'empty' => [''], 'not a timezone' => ['Mars/Olympus_Mons']]);
});
