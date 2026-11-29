<?php

use App\Enums\ListenerConnection;
use App\Models\HouseholdSettings;
use App\Mqtt\ListenerStatus;
use App\Mqtt\StatePublisher;
use App\Support\DayLabel;
use App\Support\MetaLine;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * The household settings, each section saved on its own. A new timezone or
 * Rollover time moves the next Rollover; Tasks already generated keep the
 * due_at they were given. Every save republishes, because the sensors carry
 * the household date and the Perfect Day Bonus.
 */
new #[Title('Settings')] class extends Component
{
    public string $timezone = '';

    public string $rolloverTime = '';

    public ?int $conversionRate = null;

    public ?int $cashOutMinimum = null;

    public ?int $perfectDayBonus = null;

    public function mount(): void
    {
        $settings = HouseholdSettings::current();

        $this->timezone = $settings->timezone;
        $this->rolloverTime = $settings->rollover_time;
        $this->conversionRate = $settings->conversion_rate;
        $this->cashOutMinimum = $settings->cash_out_minimum;
        $this->perfectDayBonus = $settings->perfect_day_bonus;
    }

    public function saveRewards(StatePublisher $publisher): void
    {
        $rules = HouseholdSettings::rules();

        $this->validate([
            'conversionRate' => $rules['conversion_rate'],
            'cashOutMinimum' => $rules['cash_out_minimum'],
            'perfectDayBonus' => $rules['perfect_day_bonus'],
        ]);

        HouseholdSettings::current()->update([
            'conversion_rate' => $this->conversionRate,
            'cash_out_minimum' => $this->cashOutMinimum,
            'perfect_day_bonus' => $this->perfectDayBonus,
        ]);
        $publisher->publishAll();

        Flux::toast(__('Saved.'), variant: 'success');
    }

    public function saveRollover(): void
    {
        $rules = HouseholdSettings::rules();

        $this->validate([
            'timezone' => $rules['timezone'],
            'rolloverTime' => $rules['rollover_time'],
        ]);

        HouseholdSettings::current()->update([
            'timezone' => $this->timezone,
            'rollover_time' => $this->rolloverTime,
        ]);
        // Resolved after the update, so its household clock reads the new timezone.
        app(StatePublisher::class)->publishAll();

        Flux::toast(__('Saved. The next Rollover uses it.'), variant: 'success');
    }

    public function with(ListenerStatus $listener): array
    {
        $timezone = HouseholdSettings::current()->timezone;
        $heartbeat = $listener->lastHeartbeat();
        $rollover = $listener->lastRollover();

        return [
            'timezones' => DateTimeZone::listIdentifiers(),
            'lastHeartbeat' => $heartbeat?->setTimezone($timezone)->format('D, M j, g:i:s A') ?? __('Never'),
            'connection' => ListenerConnection::of($listener->connected()),
            'lastRollover' => $rollover
                ? MetaLine::join([
                    DayLabel::for($rollover->household_date),
                    __('processed :time', ['time' => $rollover->processed_at->setTimezone($timezone)->format('g:i:s A')]),
                ])
                : __('None yet'),
        ];
    }
};
?>

<div>
    <x-page>
        <x-slot:header>
            <x-page-header :title="__('Settings')" />
        </x-slot:header>

        <x-sections>
            <x-section
                :heading="__('Day and Rollover')"
                :description="__('When one household date ends and the next begins. A change starts with the next Rollover; today’s chores keep the time they’re due.')"
            >
                <form wire:submit="saveRollover">
                    <x-fields>
                        <div class="sm:col-span-4">
                            <flux:select
                                variant="listbox"
                                searchable
                                wire:model="timezone"
                                :label="__('Timezone')"
                                data-test="timezone"
                            >
                                @foreach ($timezones as $zone)
                                    <flux:select.option :value="$zone">{{ $zone }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="sm:col-span-2">
                            <flux:input
                                type="time"
                                min="03:00"
                                wire:model="rolloverTime"
                                :label="__('Rollover time')"
                                :description="__('03:00 or later, so a daylight-saving change never moves it.')"
                                data-test="rollover-time"
                            />
                        </div>
                        <x-fields.actions>
                            <flux:button
                                type="submit"
                                data-test="save-rollover"
                                >{{ __('Save') }}</flux:button
                            >
                        </x-fields.actions>
                    </x-fields>
                </form>
            </x-section>

            <x-section
                :heading="__('Rewards')"
                :description="__('How Points turn into dollars, and what a Perfect Day earns.')"
            >
                <form wire:submit="saveRewards">
                    <x-fields>
                        <div class="sm:col-span-3">
                            <flux:input
                                type="number"
                                min="1"
                                wire:model="conversionRate"
                                :label="__('Conversion Rate')"
                                :description="__('Points per dollar.')"
                                data-test="conversion-rate"
                            />
                        </div>
                        <div class="sm:col-span-3">
                            <flux:input
                                type="number"
                                min="0"
                                wire:model="cashOutMinimum"
                                :label="__('Cash-out minimum')"
                                :description="__('In dollars. 0 for none.')"
                                data-test="cash-out-minimum"
                            />
                        </div>
                        <div class="sm:col-span-3">
                            <flux:input
                                type="number"
                                min="0"
                                wire:model="perfectDayBonus"
                                :label="__('Perfect Day Bonus')"
                                :description="__('Points. 0 for none.')"
                                data-test="perfect-day-bonus"
                            />
                        </div>
                        <x-fields.actions>
                            <flux:button
                                type="submit"
                                data-test="save-rewards"
                                >{{ __('Save') }}</flux:button
                            >
                        </x-fields.actions>
                    </x-fields>
                </form>
            </x-section>

            <x-section
                :heading="__('Listener')"
                :description="__('The process that runs each Rollover and talks to Home Assistant. Read-only.')"
            >
                <x-details>
                    <x-details.item
                        :label="__('Last heartbeat')"
                        data-test="last-heartbeat"
                        >{{ $lastHeartbeat }}</x-details.item
                    >
                    <x-details.item
                        :label="__('MQTT broker')"
                        data-test="mqtt-connected"
                    >
                        <x-status-dot :for="$connection" />
                    </x-details.item>
                    <x-details.item
                        :label="__('Last Rollover')"
                        data-test="last-rollover"
                        >{{ $lastRollover }}</x-details.item
                    >
                </x-details>
            </x-section>
        </x-sections>
    </x-page>
</div>
