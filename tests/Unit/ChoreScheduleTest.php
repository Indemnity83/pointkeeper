<?php

use App\Domain\ChoreSchedule;
use App\Enums\SchedulePreset;
use Carbon\CarbonImmutable;

it('builds the preset RRULEs', function () {
    expect(ChoreSchedule::everyDay()->rrule)->toBe('FREQ=DAILY')
        ->and(ChoreSchedule::weekdays()->rrule)->toBe('FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR')
        ->and(ChoreSchedule::weeklyOn(['FR', 'mo', 'SU'])->rrule)->toBe('FREQ=WEEKLY;BYDAY=SU,MO,FR');
});

it('refuses a weekly preset with no days or an unknown day', function (array $days) {
    ChoreSchedule::weeklyOn($days);
})->with([
    'no days' => [[]],
    'an unknown day' => [['MO', 'XX']],
])->throws(InvalidArgumentException::class);

it('recognises a stored RRULE as its preset', function (string $rrule, SchedulePreset $preset, array $days) {
    $schedule = ChoreSchedule::fromRrule($rrule);

    expect($schedule->preset)->toBe($preset)
        ->and($schedule->days)->toBe($days);
})->with([
    'every day' => ['FREQ=DAILY', SchedulePreset::EveryDay, []],
    'every day with interval 1' => ['FREQ=DAILY;INTERVAL=1', SchedulePreset::EveryDay, []],
    'weekdays' => ['FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', SchedulePreset::Weekdays, ['MO', 'TU', 'WE', 'TH', 'FR']],
    'weekdays out of order' => ['FREQ=WEEKLY;BYDAY=FR,TH,WE,TU,MO', SchedulePreset::Weekdays, ['MO', 'TU', 'WE', 'TH', 'FR']],
    'weekly on given days' => ['FREQ=WEEKLY;BYDAY=TU,SA', SchedulePreset::Weekly, ['TU', 'SA']],
    'every other day' => ['FREQ=DAILY;INTERVAL=2', SchedulePreset::Custom, []],
    'every other week' => ['FREQ=WEEKLY;INTERVAL=2;BYDAY=MO', SchedulePreset::Custom, []],
    'the first Monday of the month' => ['FREQ=MONTHLY;BYDAY=1MO', SchedulePreset::Custom, []],
]);

it('tells a valid RRULE from one that does not parse', function (string $rrule, bool $valid) {
    expect(ChoreSchedule::isValid($rrule))->toBe($valid);
})->with([
    'daily' => ['FREQ=DAILY', true],
    'monthly on the 15th' => ['FREQ=MONTHLY;BYMONTHDAY=15', true],
    'empty' => ['', false],
    'no frequency' => ['BYDAY=MO', false],
    'an unknown frequency' => ['FREQ=FORTNIGHTLY', false],
    'nonsense' => ['every tuesday', false],
    'with its own DTSTART' => ["DTSTART:20260101\nRRULE:FREQ=DAILY", false],
]);

it('refuses to build a schedule from an RRULE that does not parse', function () {
    ChoreSchedule::fromRrule('FREQ=FORTNIGHTLY');
})->throws(InvalidArgumentException::class);

it('says a schedule in words', function (string $rrule, string $words) {
    expect(ChoreSchedule::fromRrule($rrule)->inWords())->toBe($words);
})->with([
    'every day' => ['FREQ=DAILY', 'Every day'],
    'weekdays' => ['FREQ=WEEKLY;BYDAY=MO,TU,WE,TH,FR', 'Weekdays'],
    'one day a week' => ['FREQ=WEEKLY;BYDAY=TU', 'Tuesdays'],
    'two days a week' => ['FREQ=WEEKLY;BYDAY=MO,TH', 'Mondays and Thursdays'],
    'three days a week' => ['FREQ=WEEKLY;BYDAY=SU,WE,FR', 'Sundays, Wednesdays and Fridays'],
    'every other day' => ['FREQ=DAILY;INTERVAL=2', 'Every other day'],
    'the first Monday of the month' => ['FREQ=MONTHLY;BYDAY=1MO', 'Monthly on the first Monday of the month'],
]);

it('lists the next dates a schedule falls on, from a date on or after its start', function () {
    $dates = ChoreSchedule::weeklyOn(['TU', 'FR'])->upcoming(
        startsOn: CarbonImmutable::parse('2026-11-01'),
        from: CarbonImmutable::parse('2026-11-27'),
        count: 5,
    );

    expect(array_map(fn (CarbonImmutable $date) => $date->toDateString(), $dates))
        ->toBe(['2026-11-27', '2026-12-01', '2026-12-04', '2026-12-08', '2026-12-11']);
});

it('lists a schedule\'s dates from its start when it starts later', function () {
    $dates = ChoreSchedule::everyDay()->upcoming(
        startsOn: CarbonImmutable::parse('2026-12-24'),
        from: CarbonImmutable::parse('2026-11-27'),
        count: 2,
    );

    expect(array_map(fn (CarbonImmutable $date) => $date->toDateString(), $dates))->toBe(['2026-12-24', '2026-12-25']);
});
