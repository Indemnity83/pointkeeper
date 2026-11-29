<?php

use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Models\Chore;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

afterEach(fn () => CarbonImmutable::setTestNow());

it('keeps the listed Kids in the order given', function () {
    [$ava, $ben, $cara] = Kid::factory()->count(3)->create()->all();

    $chore = Chore::factory()->create()->assignKids([$cara, $ava, $ben]);
    expect($chore->kids->pluck('id')->all())->toBe([$cara->id, $ava->id, $ben->id]);

    $chore->assignKids([$ben, $cara]);
    expect($chore->kids->pluck('id')->all())->toBe([$ben->id, $cara->id]);
});

it('defaults the Missed Penalty to zero and the start to the household date', function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-28 02:00', 'America/Los_Angeles'));

    $chore = Chore::create([
        'name' => 'Dishes', 'points' => 2, 'rrule' => 'FREQ=DAILY',
        'due_window' => DueWindow::SameDay, 'assignment_mode' => AssignmentMode::Each,
    ]);

    expect($chore->missed_penalty)->toBe(0)
        ->and($chore->refresh()->starts_on->format('Y-m-d'))->toBe('2026-11-27');
});

it('refuses to store an RRULE that does not parse', function () {
    Chore::factory()->create(['rrule' => 'FREQ=FORTNIGHTLY']);
})->throws(InvalidArgumentException::class);

it('validates a Chore\'s RRULE by parsing it', function (string $rrule, bool $passes) {
    $validator = Validator::make(
        ['name' => 'Dishes', 'points' => 1, 'missed_penalty' => 0, 'rrule' => $rrule,
            'due_window' => 'same_day', 'assignment_mode' => 'each'],
        Chore::rules(),
    );

    expect($validator->passes())->toBe($passes);
})->with([
    'a preset' => ['FREQ=WEEKLY;BYDAY=MO,WE', true],
    'custom' => ['FREQ=MONTHLY;BYMONTHDAY=1', true],
    'garbage' => ['every tuesday', false],
]);

it('requires a period and an anchor for a Rotation', function () {
    $validator = Validator::make(
        ['name' => 'Dogs', 'points' => 1, 'rrule' => 'FREQ=DAILY', 'due_window' => 'same_day', 'assignment_mode' => 'rotation'],
        Chore::rules(),
    );

    expect($validator->errors()->keys())->toEqualCanonicalizing(['rotation_period', 'rotation_anchor']);
});
