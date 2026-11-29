<?php

use App\Domain\HouseholdClock;
use App\Enums\ListenerConnection;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Rollover;
use App\Models\Task;
use App\Mqtt\ListenerStatus;
use App\Mqtt\MqttGateway;
use App\Mqtt\RecordingGateway;
use App\Mqtt\Topics;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    HouseholdSettings::current()->update(['timezone' => 'America/Los_Angeles', 'rollover_time' => '03:00']);
});

function settingsPage(): Testable
{
    return Livewire::actingAs(HouseholdParent::factory()->create())->test('pages::settings');
}

it('saves the timezone and Rollover time', function () {
    settingsPage()
        ->assertSet('timezone', 'America/Los_Angeles')
        ->assertSet('rolloverTime', '03:00')
        ->assertSeeHtml('wire:submit="saveRollover"')
        ->set('timezone', 'Europe/London')
        ->set('rolloverTime', '05:30')
        ->call('saveRollover')
        ->assertHasNoErrors();

    expect(HouseholdSettings::current()->only('timezone', 'rollover_time'))
        ->toBe(['timezone' => 'Europe/London', 'rollover_time' => '05:30']);
});

it('republishes the household sensor when the rewards are saved, so the Board shows the new Perfect Day Bonus', function () {
    $mqtt = new RecordingGateway;
    $this->app->instance(MqttGateway::class, $mqtt);

    settingsPage()
        ->set('conversionRate', 10)
        ->set('cashOutMinimum', 50)
        ->set('perfectDayBonus', 9)
        ->call('saveRewards')
        ->assertHasNoErrors();

    expect($mqtt->json(Topics::HOUSEHOLD_ATTRIBUTES)['perfect_day_bonus'])->toBe(9);
});

it('republishes the household sensor when the timezone changes, because it moves the household date', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 18:00', 'America/Los_Angeles'));
    $mqtt = new RecordingGateway;
    $this->app->instance(MqttGateway::class, $mqtt);

    settingsPage()
        ->set('timezone', 'Asia/Tokyo')
        ->call('saveRollover')
        ->assertHasNoErrors();

    expect($mqtt->json(Topics::HOUSEHOLD_ATTRIBUTES)['date'])->toBe('2026-11-29');
});

it('shows the listener’s last heartbeat, its MQTT connection and the last Rollover processed', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00', 'America/Los_Angeles'));
    $status = Mockery::mock(ListenerStatus::class);
    $status->allows([
        'lastHeartbeat' => CarbonImmutable::parse('2026-11-28 07:59:30', 'America/Los_Angeles')->utc(),
        'connected' => true,
        'lastRollover' => new Rollover([
            'household_date' => CarbonImmutable::parse('2026-11-28', 'UTC'),
            'processed_at' => CarbonImmutable::parse('2026-11-28 03:00:04', 'America/Los_Angeles')->utc(),
        ]),
    ]);
    app()->instance(ListenerStatus::class, $status);

    settingsPage()
        ->assertSeeHtml('data-test="last-heartbeat"')
        ->assertSee('7:59:30 AM')
        ->assertSeeHtml('data-test="mqtt-connected"')
        ->assertSee(ListenerConnection::Connected->label())
        ->assertSeeHtml('data-test="last-rollover"')
        ->assertSee('Sat, Nov 28')
        ->assertSee('3:00:04 AM');
});

it('shows a listener that has never run, and no broker connection', function () {
    $status = Mockery::mock(ListenerStatus::class);
    $status->allows(['lastHeartbeat' => null, 'connected' => false, 'lastRollover' => null]);
    app()->instance(ListenerStatus::class, $status);

    settingsPage()
        ->assertSeeHtml('data-test="last-heartbeat"')
        ->assertSee(ListenerConnection::Disconnected->label())
        ->assertDontSee(ListenerConnection::Connected->label());
});

it('saves the Conversion Rate, Cash-out minimum and Perfect Day Bonus', function () {
    settingsPage()
        ->assertSet('conversionRate', 10)
        ->assertSeeHtml('wire:submit="saveRewards"')
        ->set('conversionRate', 20)
        ->set('cashOutMinimum', 5)
        ->set('perfectDayBonus', 0)
        ->call('saveRewards')
        ->assertHasNoErrors();

    expect(HouseholdSettings::current()->only('conversion_rate', 'cash_out_minimum', 'perfect_day_bonus'))
        ->toBe(['conversion_rate' => 20, 'cash_out_minimum' => 5, 'perfect_day_bonus' => 0]);
});

it('refuses a Conversion Rate of zero', function () {
    settingsPage()
        ->set('conversionRate', 0)
        ->call('saveRewards')
        ->assertHasErrors(['conversionRate' => 'min']);

    expect(HouseholdSettings::current()->conversion_rate)->toBe(10);
});

it('refuses a Rollover time before 03:00 and keeps the old one', function () {
    settingsPage()
        ->set('rolloverTime', '02:30')
        ->call('saveRollover')
        ->assertHasErrors(['rolloverTime' => 'after_or_equal']);

    expect(HouseholdSettings::current()->rollover_time)->toBe('03:00');
});

it('moves the next Rollover and leaves today’s Tasks due when they were', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-28 08:00', 'America/Los_Angeles'));
    $dueAt = CarbonImmutable::parse('2026-11-29 03:00', 'America/Los_Angeles')->utc();
    $task = Task::factory()->create(['household_date' => '2026-11-28', 'due_at' => $dueAt]);

    settingsPage()
        ->set('rolloverTime', '06:00')
        ->call('saveRollover')
        ->assertHasNoErrors();

    expect($task->fresh()->due_at->equalTo($dueAt))->toBeTrue()
        ->and(app(HouseholdClock::class)->rolloverInstant(HouseholdClock::date('2026-11-29'))->toIso8601String())
        ->toBe('2026-11-29T14:00:00+00:00');
});
