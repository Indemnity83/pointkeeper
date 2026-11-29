<?php

use App\Domain\CashOutRefused;
use App\Domain\CashOuts;
use App\Domain\Ledger;
use App\Enums\LedgerReason;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Mqtt\StatePublisher;
use App\Support\MetaLine;
use Flux\Flux;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/*
 * A kid's page: their profile (edited in a drawer, the slug never), their
 * Ledger newest first with its running balance, and the parent acts that
 * move Points directly: a Bonus, an Adjustment (an opening balance too)
 * and a Cash-out. Each records the acting parent and republishes the kid.
 */
new class extends Component
{
    use WithPagination;

    /** The drawers this page opens. */
    private const DRAWERS = ['bonus', 'adjustment', 'cash-out', 'edit-kid'];

    #[Locked]
    public Kid $kid;

    public string $points = '';

    public string $note = '';

    public string $dollars = '';

    public string $name = '';

    public string $color = '';

    public string $avatar = '';

    public function open(string $drawer): void
    {
        abort_unless(in_array($drawer, self::DRAWERS, true), 404);

        $this->reset('points', 'note', 'dollars');
        $this->fill($this->kid->only('name', 'color', 'avatar'));
        $this->resetValidation();

        Flux::modal($drawer)->show();
    }

    public function giveBonus(Ledger $ledger, StatePublisher $publisher): void
    {
        $this->validate([
            'points' => ['required', 'integer', 'min:1', 'max:100000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $ledger->post($this->kid, LedgerReason::Bonus, (int) $this->points, note: filled($this->note) ? $this->note : null, parent: auth()->user());

        $this->posted('bonus', $publisher);
    }

    public function adjust(Ledger $ledger, StatePublisher $publisher): void
    {
        $this->validate([
            'points' => ['required', 'integer', 'not_in:0', 'min:-100000', 'max:100000'],
            'note' => ['required', 'string', 'max:500'],
        ]);

        $ledger->post($this->kid, LedgerReason::Adjustment, (int) $this->points, note: $this->note, parent: auth()->user());

        $this->posted('adjustment', $publisher);
    }

    public function cashOut(CashOuts $cashOuts, StatePublisher $publisher): void
    {
        $this->validate(['dollars' => ['required', 'integer', 'min:1', 'max:100000']]);

        try {
            $cashOuts->record($this->kid, (int) $this->dollars, auth()->user());
        } catch (CashOutRefused $refused) {
            $this->addError('dollars', $refused->getMessage());

            return;
        }

        $this->posted('cash-out', $publisher);
    }

    public function save(StatePublisher $publisher): void
    {
        $this->kid->update($this->validate(Kid::rules()));

        $publisher->publishKids([$this->kid->id]);
        Flux::modal('edit-kid')->close();
    }

    public function archive(StatePublisher $publisher): void
    {
        $this->kid->update(['archived_at' => now()]);

        $publisher->publishAll();
        Flux::modal('archive-kid')->close();
        Flux::modal('edit-kid')->close();
    }

    public function with(CashOuts $cashOuts): array
    {
        $dollars = filter_var($this->dollars, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);

        return [
            'balance' => $this->kid->balance(),
            'entries' => $this->kid->ledgerEntries()
                ->withRunningBalance()
                ->with('task.chore', 'bounty', 'parent')
                ->orderByDesc('id')
                ->paginate(25),
            'timezone' => HouseholdSettings::current()->timezone,
            'conversionRate' => HouseholdSettings::current()->conversion_rate,
            'cashOutMinimum' => $cashOuts->minimum(),
            'cashOutPoints' => $dollars === false ? null : $cashOuts->points($dollars),
        ];
    }

    public function render()
    {
        return $this->view()->title($this->kid->name);
    }

    private function posted(string $drawer, StatePublisher $publisher): void
    {
        $publisher->publishKids([$this->kid->id]);

        $this->reset('points', 'note', 'dollars');
        $this->resetPage();
        Flux::modal($drawer)->close();
    }
};
?>

<div>
    <x-page>
        <x-slot:header>
            <x-page-header
                :title="$kid->name"
                :meta="trans_choice(':count pt|:count pts', $balance)"
                data-test="balance"
            >
                <x-slot:badge><x-status-badge :for="$kid" /></x-slot:badge>
            </x-page-header>
        </x-slot:header>

        <div class="space-y-10">
            <x-group
                :heading="__('Profile')"
                flush
            >
                <x-slot:band>
                    <flux:button
                        size="xs"
                        wire:click="open('edit-kid')"
                        data-test="edit-kid"
                        >{{ __('Edit') }}</flux:button
                    >
                </x-slot:band>
                <x-details inset>
                    <x-details.item :label="__('Avatar')">
                        <x-avatar
                            :user="$kid"
                            size="sm"
                            circle
                        />
                    </x-details.item>
                    <x-details.item :label="__('Color')">
                        <span class="flex items-center gap-2">
                            <span
                                class="size-4 rounded-full"
                                style="background-color: {{ $kid->color }}"
                            ></span>
                            {{ $kid->color }}
                        </span>
                    </x-details.item>
                    <x-details.item :label="__('Slug')">
                        <span class="font-mono">{{ $kid->slug }}</span>
                    </x-details.item>
                </x-details>
            </x-group>

            <section data-test="ledger">
                <x-section-band :heading="__('Ledger')">
                    <flux:button
                        size="xs"
                        icon="plus"
                        wire:click="open('bonus')"
                        :aria-label="__('Give a Bonus')"
                        data-test="open-bonus"
                        >{{ __('Bonus') }}</flux:button
                    >
                    <flux:button
                        size="xs"
                        icon="plus"
                        wire:click="open('adjustment')"
                        :aria-label="__('Make an Adjustment')"
                        data-test="open-adjustment"
                        >{{ __('Adjustment') }}</flux:button
                    >
                    <flux:button
                        size="xs"
                        icon="plus"
                        wire:click="open('cash-out')"
                        :aria-label="__('Record a Cash-out')"
                        data-test="open-cash-out"
                        >{{ __('Cash-out') }}</flux:button
                    >
                </x-section-band>

                @if ($entries->isEmpty())
                    <x-empty-state
                        class="mt-4"
                        :heading="__('No Ledger Entries yet')"
                        :text="__('Every change to :kid’s Points lands here: chores, Bonuses, Bounties, Cash-outs. An opening balance is an Adjustment.', ['kid' => $kid->name])"
                    >
                        <flux:button
                            icon="plus"
                            wire:click="open('adjustment')"
                            >{{ __('Adjustment') }}</flux:button
                        >
                    </x-empty-state>
                @else
                    <flux:table
                        class="mt-1"
                        :paginate="$entries"
                    >
                        <flux:table.columns>
                            <flux:table.column class="max-md:hidden">{{ __('When') }}</flux:table.column>
                            <flux:table.column>{{ __('Entry') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Points') }}</flux:table.column>
                            <flux:table.column
                                align="end"
                                class="max-md:hidden"
                                >{{ __('Balance') }}</flux:table.column
                            >
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($entries as $entry)
                                <flux:table.row
                                    wire:key="entry-{{ $entry->id }}"
                                    data-test="entry-{{ $entry->id }}"
                                >
                                    <flux:table.cell class="whitespace-nowrap max-md:hidden">
                                        {{ $entry->created_at->timezone($timezone)->format('M j, g:i a') }}
                                    </flux:table.cell>
                                    <flux:table.cell>
                                        <div class="font-medium text-zinc-800 dark:text-white">
                                            {{ __($entry->reason->label()) }}
                                        </div>
                                        <p class="text-xs/5 whitespace-normal text-zinc-500 dark:text-zinc-400">
                                            {{ MetaLine::join([
                                                $entry->subject(),
                                                $entry->note,
                                                $entry->parent?->name,
                                            ]) }}
                                        </p>
                                        <p class="text-xs/5 text-zinc-500 md:hidden dark:text-zinc-400">
                                            {{ $entry->created_at->timezone($timezone)->format('M j, g:i a') }}
                                        </p>
                                    </flux:table.cell>
                                    <flux:table.cell
                                        align="end"
                                        variant="strong"
                                    >
                                        <x-points
                                            :amount="$entry->points"
                                            signed
                                            :missed="$entry->reason->isMissed()"
                                        />
                                    </flux:table.cell>
                                    <flux:table.cell
                                        align="end"
                                        class="max-md:hidden"
                                        data-test="running-{{ $entry->id }}"
                                    >
                                        <x-points :amount="(int) $entry->running_balance" />
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </section>
        </div>
    </x-page>

    <x-drawer
        name="bonus"
        :heading="__('Give :kid a Bonus', ['kid' => $kid->name])"
    >
        <x-drawer.form wire:submit="giveBonus">
            <flux:input
                type="number"
                min="1"
                max="100000"
                wire:model="points"
                :label="__('Points')"
                data-test="bonus-points"
            />
            <flux:textarea
                wire:model="note"
                :label="__('Note')"
                :description="__('Optional. Kept with the Bonus on the Ledger.')"
                rows="3"
            />
            <x-drawer.footer>
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="give-bonus"
                    >{{ __('Give Bonus') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>

    <x-drawer
        name="adjustment"
        :heading="__('Adjust :kid’s Points', ['kid' => $kid->name])"
    >
        <x-slot:description>{{ __('An Adjustment sets things straight, such as an opening balance. Use a minus sign to take Points away.') }}</x-slot:description>
        <x-drawer.form wire:submit="adjust">
            <flux:input
                type="number"
                min="-100000"
                max="100000"
                wire:model="points"
                :label="__('Points')"
                data-test="adjustment-points"
            />
            <flux:textarea
                wire:model="note"
                :label="__('Note')"
                :description="__('Required. Say why, for the Ledger.')"
                rows="3"
            />
            <x-drawer.footer>
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="adjust"
                    >{{ __('Make Adjustment') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>

    <x-drawer
        name="cash-out"
        :heading="__('Record a Cash-out for :kid', ['kid' => $kid->name])"
    >
        <x-slot:description>
            {{ MetaLine::join([
                __('Balance :points', ['points' => trans_choice(':count pt|:count pts', $balance)]),
                trans_choice(':count pt a dollar|:count pts a dollar', $conversionRate),
                __('At least $:minimum', ['minimum' => $cashOutMinimum]),
            ]) }}
        </x-slot:description>
        <x-drawer.form wire:submit="cashOut">
            <flux:input
                type="number"
                min="{{ $cashOutMinimum }}"
                max="100000"
                step="1"
                icon="currency-dollar"
                wire:model.live.debounce.300ms="dollars"
                :label="__('Dollars')"
                :description="__('Whole dollars handed to the kid.')"
                data-test="cash-out-dollars"
            />
            <x-drawer.footer>
                @if ($cashOutPoints !== null)
                    <x-slot:start>
                        <flux:text data-test="cash-out-points">
                            <x-money :amount="(int) $dollars * 100" />
                            {{ __('is') }}
                            <x-points :amount="$cashOutPoints" />
                        </flux:text>
                    </x-slot:start>
                @endif
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="cash-out"
                    >{{ __('Record Cash-out') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>

    <x-drawer
        name="edit-kid"
        :heading="__('Edit :kid', ['kid' => $kid->name])"
    >
        <x-drawer.form wire:submit="save">
            @include ('partials.kid-profile-fields')

            <x-drawer.footer>
                @unless ($kid->isArchived())
                    <x-slot:start>
                        <x-danger-button
                            x-on:click="$flux.modal('archive-kid').show()"
                            data-test="open-archive"
                            >{{ __('Archive') }}</x-danger-button
                        >
                    </x-slot:start>
                @endunless
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="save-kid"
                    >{{ __('Save kid') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>

    <x-confirm-modal
        name="archive-kid"
        :heading="__('Archive :kid?', ['kid' => $kid->name])"
        :confirm="__('Archive :kid', ['kid' => $kid->name])"
        action="archive"
        variant="danger"
        :callout="__(':kid’s Ledger and balance are kept.', ['kid' => $kid->name])"
    >
        <flux:text>{{ __(':kid leaves the Board and gets no new chores.', ['kid' => $kid->name]) }}</flux:text>
    </x-confirm-modal>
</div>
