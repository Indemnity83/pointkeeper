<?php

use App\Models\Kid;
use App\Mqtt\StatePublisher;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * Kids: every kid with their balance, in the household's order (dragged
 * to reorder), each opening their page. Adding a kid is a drawer; their
 * slug comes from the name, once. Archived kids are listed under the rest.
 * Every change republishes over MQTT.
 */
new #[Title('Kids')] class extends Component
{
    public string $name = '';

    public string $color = '#6366f1';

    public string $avatar = '';

    public function openAdd(): void
    {
        $this->reset('name', 'color', 'avatar');
        $this->resetValidation();
    }

    public function add(StatePublisher $publisher): void
    {
        $profile = $this->validate(Kid::rules());

        Kid::create([...$profile, 'sort_order' => Kid::nextSortOrder()]);

        $publisher->publishAll();

        $this->reset('name', 'color', 'avatar');
        Flux::modal('add-kid')->close();
    }

    public function reorder(int $kidId, int $position, StatePublisher $publisher): void
    {
        $ids = Kid::active()->pluck('id')->reject(fn (int $id) => $id === $kidId)->values()->all();

        if (count($ids) === Kid::active()->count()) {
            return;
        }

        array_splice($ids, max(0, min($position, count($ids))), 0, [$kidId]);
        Kid::reorder($ids);

        $publisher->publishAll();
    }

    public function with(): array
    {
        return [
            'kids' => Kid::active()->withBalance()->get(),
            'archived' => Kid::whereNotNull('archived_at')->withBalance()->orderBy('name')->get(),
        ];
    }
};
?>

<div>
    <x-page>
        <x-slot:header>
            <x-page-header :title="__('Kids')">
                <x-slot:action>
                    <x-action-button
                        icon="plus"
                        x-on:click="$flux.modal('add-kid').show()"
                        wire:click="openAdd"
                        data-test="add-kid"
                        >{{ __('Add a kid') }}</x-action-button
                    >
                </x-slot:action>
            </x-page-header>
        </x-slot:header>

        @if ($kids->isEmpty() && $archived->isEmpty())
            <x-empty-state
                :heading="__('No kids yet')"
                :text="__('Each kid earns Points from their chores and shows on the Board with their balance.')"
            >
                <flux:button
                    icon="plus"
                    x-on:click="$flux.modal('add-kid').show()"
                    wire:click="openAdd"
                    >{{ __('Add a kid') }}</flux:button
                >
            </x-empty-state>
        @else
            <flux:table bleed>
                <flux:table.columns>
                    <flux:table.column>{{ __('Kid') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Balance') }}</flux:table.column>
                    <flux:table.column class="w-8" />
                </flux:table.columns>
                <flux:table.rows wire:sort="reorder">
                    @foreach ($kids as $kid)
                        <x-link-row
                            wire:key="kid-{{ $kid->id }}"
                            wire:sort:item="{{ $kid->id }}"
                            data-test="kid-{{ $kid->id }}"
                        >
                            <flux:table.cell>
                                <div class="flex items-center gap-3">
                                    <x-drag-handle wire:sort:handle />
                                    <x-avatar
                                        :user="$kid"
                                        size="sm"
                                        circle
                                        class="pointer-events-none"
                                    />
                                    <x-row-link :href="route('kids.show', $kid)">{{ $kid->name }}</x-row-link>
                                    <x-status-badge
                                        :for="$kid"
                                        class="pointer-events-none"
                                    />
                                </div>
                            </flux:table.cell>
                            <flux:table.cell
                                align="end"
                                variant="strong"
                                data-test="balance-{{ $kid->id }}"
                            >
                                <x-points :amount="$kid->balance()" />
                            </flux:table.cell>
                        </x-link-row>
                    @endforeach
                </flux:table.rows>
            </flux:table>

            @if ($archived->isNotEmpty())
                <section class="mt-12">
                    <x-section-band :heading="__('Archived')" />
                    <x-list class="mt-1">
                        @foreach ($archived as $kid)
                            <x-list.item
                                :href="route('kids.show', $kid)"
                                wire:key="archived-{{ $kid->id }}"
                                data-test="archived-{{ $kid->id }}"
                            >
                                <x-slot:leading>
                                    <x-avatar
                                        :user="$kid"
                                        size="xs"
                                        circle
                                    />
                                </x-slot:leading>
                                {{ $kid->name }}
                                <x-slot:end><x-points :amount="$kid->balance()" /></x-slot:end>
                            </x-list.item>
                        @endforeach
                    </x-list>
                </section>
            @endif
        @endif
    </x-page>

    <x-drawer
        name="add-kid"
        :heading="__('Add a kid')"
    >
        <x-drawer.form wire:submit="add">
            @include ('partials.kid-profile-fields')

            <x-drawer.footer>
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="save-kid"
                    >{{ __('Add kid') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>
</div>
