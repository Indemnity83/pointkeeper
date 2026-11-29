<?php

use App\Support\DayLabel;
use Carbon\CarbonImmutable;

it('labels a household date with its weekday, month and day', function () {
    expect(DayLabel::for(CarbonImmutable::parse('2026-11-28')))->toBe('Sat, Nov 28');
});

it('adds the year only when the date is in another year than today', function (string $today, string $label) {
    expect(DayLabel::for(CarbonImmutable::parse('2026-12-31'), CarbonImmutable::parse($today)))->toBe($label);
})->with([
    'the same year' => ['2026-06-01', 'Thu, Dec 31'],
    'another year' => ['2027-01-01', 'Thu, Dec 31, 2026'],
]);
