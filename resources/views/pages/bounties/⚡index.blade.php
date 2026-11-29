<?php

use App\Domain\Bounties;
use App\Domain\HouseholdClock;
use App\Enums\BountyStatus;
use App\Models\Bounty;
use App\Mqtt\StatePublisher;
use App\Support\MetaLine;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Bounties: post one, see them grouped open, taken, expired and cancelled,
 * cancel an open one or reverse a taken one. Every change republishes the
 * household (and, on a reversal, the kid who loses the Points) over MQTT.
 */
new #[Title('Bounties')] class extends Component
{
    #[Locked]
    public ?int $bountyId = null;

    public string $name = '';

    public ?int $points = null;

    public string $expiresOn = '';

    public function openPost(): void
    {
        $this->reset('name', 'points', 'expiresOn');
        $this->resetValidation();
    }

    public function post(HouseholdClock $clock, StatePublisher $publisher): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'points' => ['required', 'integer', 'min:1', 'max:10000'],
            'expiresOn' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.$clock->today()->toDateString()],
        ]);

        Bounty::create([
            'name' => $this->name,
            'points' => $this->points,
            'expires_on' => filled($this->expiresOn) ? HouseholdClock::date($this->expiresOn) : null,
            'status' => BountyStatus::Open,
            'created_by' => auth()->id(),
        ]);

        $publisher->publishKids([]);

        $this->reset('name', 'points', 'expiresOn');
        Flux::modal('post-bounty')->close();
    }

    public function open(int $bountyId): void
    {
        $this->bountyId = Bounty::findOrFail($bountyId)->id;
    }

    public function cancel(Bounties $bounties, StatePublisher $publisher): void
    {
        if (! $bounties->cancel($this->bounty())) {
            Flux::toast(__('That Bounty is no longer open.'), variant: 'warning');

            return;
        }

        $publisher->publishKids([]);
        $this->closeBounty();
    }

    public function reverse(Bounties $bounties, StatePublisher $publisher): void
    {
        $bounty = $this->bounty();
        $kidId = $bounty->taken_by;

        if (! $bounties->reverse($bounty)) {
            Flux::toast(__('That Bounty is no longer taken.'), variant: 'warning');

            return;
        }

        $publisher->publishKids([$kidId]);
        $this->closeBounty();
    }

    public function with(HouseholdClock $clock): array
    {
        $groups = Bounty::query()
            ->with('takenBy', 'createdBy')
            ->latest()->orderByDesc('id')
            ->get()
            ->groupBy(fn (Bounty $bounty) => $bounty->status->value);

        return [
            'today' => $clock->today(),
            'timezone' => $clock->timezone,
            'groups' => collect(BountyStatus::cases())
                ->filter(fn (BountyStatus $status) => $groups->has($status->value))
                ->mapWithKeys(fn (BountyStatus $status) => [$status->value => [$status, $groups[$status->value]]]),
            'selected' => $this->bountyId ? $this->bounty()->load('takenBy', 'createdBy') : null,
        ];
    }

    private function bounty(): Bounty
    {
        return Bounty::findOrFail($this->bountyId);
    }

    private function closeBounty(): void
    {
        Flux::modals()->close();
        $this->bountyId = null;
    }
};
?>

<div>
    <x-page>
        <x-slot:header>
            <x-page-header
                :title="__('Bounties')"
                :meta="__('One-off jobs. The first kid to do one gets its Points.')"
            >
                <x-slot:action>
                    <flux:modal.trigger name="post-bounty">
                        <x-action-button
                            icon="plus"
                            wire:click="openPost"
                            data-test="post-bounty"
                            >{{ __('Post a Bounty') }}</x-action-button
                        >
                    </flux:modal.trigger>
                </x-slot:action>
            </x-page-header>
        </x-slot:header>

        @if ($groups->isEmpty())
            <x-empty-state
                :heading="__('No Bounties yet')"
                :text="__('A Bounty shows on the Board until a kid does it, it expires or you cancel it.')"
            >
                <flux:modal.trigger name="post-bounty">
                    <flux:button
                        icon="plus"
                        wire:click="openPost"
                        >{{ __('Post a Bounty') }}</flux:button
                    >
                </flux:modal.trigger>
            </x-empty-state>
        @else
            <div class="space-y-8">
                @foreach ($groups as [$status, $bounties])
                    <section
                        wire:key="group-{{ $status->value }}"
                        data-test="group-{{ $status->value }}"
                    >
                        <x-section-band :heading="__($status->label())" />
                        <x-list class="mt-1">
                            @foreach ($bounties as $bounty)
                                <x-list.item
                                    modal="bounty"
                                    wire:click="open({{ $bounty->id }})"
                                    wire:key="bounty-{{ $bounty->id }}"
                                    data-test="bounty-{{ $bounty->id }}"
                                >
                                    @if ($bounty->takenBy)
                                        <x-slot:leading>
                                            <x-avatar
                                                :user="$bounty->takenBy"
                                                size="xs"
                                                circle
                                            />
                                        </x-slot:leading>
                                    @endif
                                    {{ $bounty->name }}
                                    <x-slot:meta>
                                        {{ match ($status) {
                                            BountyStatus::Open => $bounty->expires_on ? __('Expires after :date', ['date' => $bounty->expires_on->format('D, M j')]) : __('No expiry'),
                                            BountyStatus::Taken => MetaLine::join([$bounty->takenBy?->name, $bounty->taken_at?->setTimezone($timezone)->format('M j, g:ia')]),
                                            BountyStatus::Expired => __('Expired after :date', ['date' => $bounty->expires_on?->format('D, M j')]),
                                            BountyStatus::Cancelled => __('Posted :date', ['date' => $bounty->created_at->setTimezone($timezone)->format('M j')]),
                                        } }}
                                    </x-slot:meta>
                                    <x-slot:end>{{ trans_choice(':count pt|:count pts', $bounty->points) }}</x-slot:end>
                                </x-list.item>
                            @endforeach
                        </x-list>
                    </section>
                @endforeach
            </div>
        @endif
    </x-page>

    <x-drawer
        name="post-bounty"
        :heading="__('Post a Bounty')"
    >
        <x-slot:description>{{ __('It shows on the Board until a kid does it.') }}</x-slot:description>

        <x-drawer.form wire:submit="post">
            <flux:input
                wire:model="name"
                :label="__('Name')"
                data-test="bounty-name"
            />

            <flux:input
                type="number"
                wire:model="points"
                :label="__('Points')"
                min="1"
                max="10000"
                data-test="bounty-points"
            />

            <flux:input
                type="date"
                wire:model="expiresOn"
                :label="__('Expires after')"
                :description="__('Optional. The last day a kid can do it.')"
                :min="$today->toDateString()"
                data-test="bounty-expires-on"
            />

            <x-drawer.footer>
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="post"
                    >{{ __('Post Bounty') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>

    <x-drawer
        name="bounty"
        :heading="$selected?->name ?? __('Bounty')"
    >
        @if ($selected)
            <x-slot:description>{{ trans_choice(':count pt|:count pts', $selected->points) }}</x-slot:description>

            <x-details>
                <x-details.item :label="__('Status')">
                    <x-status-badge :for="$selected->status" />
                </x-details.item>
                <x-details.item :label="__('Expires after')">
                    {{ $selected->expires_on?->format('l, M j') ?? __('No expiry') }}
                </x-details.item>
                @if ($selected->takenBy)
                    <x-details.item :label="__('Taken by')">
                        {{ MetaLine::join([$selected->takenBy->name, $selected->taken_at?->setTimezone($timezone)->format('M j, g:ia')]) }}
                    </x-details.item>
                @endif
                <x-details.item :label="__('Posted')">
                    {{ MetaLine::join([$selected->created_at->setTimezone($timezone)->format('M j, g:ia'), $selected->createdBy?->name]) }}
                </x-details.item>
            </x-details>

            @if (in_array($selected->status, [BountyStatus::Open, BountyStatus::Taken], true))
                <x-drawer.footer>
                    <x-slot:start>
                        @if ($selected->status === BountyStatus::Open)
                            <x-danger-button
                                x-on:click="$flux.modal('cancel-bounty').show()"
                                data-test="open-cancel"
                                >{{ __('Cancel Bounty') }}</x-danger-button
                            >
                        @else
                            <x-danger-button
                                x-on:click="$flux.modal('reverse-bounty').show()"
                                data-test="open-reverse"
                                >{{ __('Reverse') }}</x-danger-button
                            >
                        @endif
                    </x-slot:start>
                    <flux:modal.close>
                        <flux:button variant="ghost">{{ __('Done') }}</flux:button>
                    </flux:modal.close>
                </x-drawer.footer>
            @endif
        @endif
    </x-drawer>

    @if ($selected)
        <x-confirm-modal
            name="cancel-bounty"
            :heading="__('Cancel “:name”?', ['name' => $selected->name])"
            :confirm="__('Cancel Bounty')"
            :cancel="__('Keep it')"
            action="cancel"
            variant="danger"
        >
            <flux:text>{{ __('It comes off the Board, and no kid can do it.') }}</flux:text>
        </x-confirm-modal>

        @if ($selected->takenBy)
            <x-confirm-modal
                name="reverse-bounty"
                :heading="__('Take “:name” back from :kid?', ['name' => $selected->name, 'kid' => $selected->takenBy->name])"
                :confirm="__('Reverse')"
                action="reverse"
                variant="danger"
            >
                <flux:text>{{ __('It goes back on the Board for any kid to do.') }}</flux:text>
                <x-slot:result>
                    {{ __(':kid loses :points.', ['kid' => $selected->takenBy->name, 'points' => trans_choice(':count pt|:count pts', $selected->points)]) }}
                </x-slot:result>
            </x-confirm-modal>
        @endif
    @endif
</div>
