<?php

use App\Domain\ChoreSchedule;
use App\Enums\SchedulePreset;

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
