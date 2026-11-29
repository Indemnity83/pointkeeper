<?php

use App\Domain\DayOffIsPast;
use App\Domain\DaysOff;
use App\Domain\HouseholdClock;
use App\Models\DayOff;
use App\Models\Kid;
use App\Mqtt\StatePublisher;
use App\Support\MetaLine;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/*
 * Days Off: upcoming ones (current ones included) and past ones, which are
 * read-only. A parent adds one for a kid or the whole household, seeing
 * which of today's Tasks it removes first, and removes what is left of an
 * upcoming or current one. Every change republishes the kids it covers.
 */
new #[Title('Days Off')] class extends Component
{
    use WithPagination;

    #[Locked]
    public ?int $showingId = null;

    public string $kidId = '';

    public string $startsOn = '';

    public string $endsOn = '';

    public string $note = '';

    public function openAdd(HouseholdClock $clock): void
    {
        $this->reset('kidId', 'note');
        $this->startsOn = $this->endsOn = $clock->today()->toDateString();
        $this->resetValidation();
    }

    public function updatedStartsOn(): void
    {
        if ($this->endsOn === '' || $this->endsOn < $this->startsOn) {
            $this->endsOn = $this->startsOn;
        }
    }

    public function add(DaysOff $daysOff, HouseholdClock $clock, StatePublisher $publisher): void
    {
        $this->validate([
            'kidId' => ['nullable', Rule::exists(Kid::class, 'id')->whereNull('archived_at')],
            'startsOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$clock->today()->toDateString()],
            'endsOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:startsOn'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $dayOff = $daysOff->add(
            $this->kid(),
            HouseholdClock::date($this->startsOn),
            HouseholdClock::date($this->endsOn),
            filled($this->note) ? $this->note : null,
        );

        $publisher->publishKids($dayOff->kidIds());

        $this->reset('kidId', 'startsOn', 'endsOn', 'note');
        Flux::modal('add-day-off')->close();
    }

    public function show(int $dayOffId): void
    {
        $this->showingId = DayOff::findOrFail($dayOffId)->id;
    }

    public function remove(DaysOff $daysOff, StatePublisher $publisher): void
    {
        $dayOff = DayOff::findOrFail($this->showingId);

        try {
            $daysOff->remove($dayOff);
        } catch (DayOffIsPast) {
            Flux::toast(__('That Day Off is over, so it stays as it was.'), variant: 'warning');

            return;
        }

        $publisher->publishKids($dayOff->kidIds());

        $this->reset('showingId');
        Flux::modal('remove-day-off')->close();
        Flux::modal('day-off')->close();
    }

    public function with(HouseholdClock $clock, DaysOff $daysOff): array
    {
        $today = $clock->today();
        $showing = $this->showingId ? DayOff::with('kid', 'parent')->find($this->showingId) : null;

        return [
            'today' => $today,
            'kids' => Kid::active()->get(),
            'upcoming' => DayOff::with('kid')->whereDate('ends_on', '>=', $today)->orderBy('starts_on')->orderBy('id')->get(),
            'past' => DayOff::with('kid')->whereDate('ends_on', '<', $today)->orderByDesc('ends_on')->orderByDesc('id')->simplePaginate(20, pageName: 'past'),
            'removes' => $this->removedTasks($daysOff),
            'showing' => $showing,
            'removable' => $showing?->isRemovableOn($today) ?? false,
            'removeHeading' => $showing ? $this->removeHeading($showing, $today) : null,
        ];
    }

    /** The open Tasks for today the Day Off being added would remove, once its dates are valid. */
    private function removedTasks(DaysOff $daysOff): Collection
    {
        try {
            $startsOn = HouseholdClock::date($this->startsOn);
            $endsOn = HouseholdClock::date($this->endsOn);
        } catch (Throwable) {
            return collect();
        }

        return $daysOff->tasksRemovedBy($this->kid(), $startsOn, $endsOn)->load('chore', 'kid');
    }

    /** Removing an upcoming Day Off deletes it; a current one ends today instead. */
    private function removeHeading(DayOff $dayOff, CarbonImmutable $today): string
    {
        return $dayOff->starts_on->greaterThan($today)
            ? __('Remove :who’s Day Off?', ['who' => $dayOff->whoLabel()])
            : __('End :who’s Day Off today?', ['who' => $dayOff->whoLabel()]);
    }

    private function kid(): ?Kid
    {
        return filled($this->kidId) ? Kid::active()->find($this->kidId) : null;
    }
};
?>

<div>
    <x-page>
        <x-slot:header>
            <x-page-header :title="__('Days Off')">
                <x-slot:action>
                    <x-action-button
                        icon="plus"
                        x-on:click="$flux.modal('add-day-off').show()"
                        wire:click="openAdd"
                        data-test="add-day-off"
                        >{{ __('Add a Day Off') }}</x-action-button
                    >
                </x-slot:action>
            </x-page-header>
        </x-slot:header>

        <section data-test="upcoming">
            <x-section-band :heading="__('Upcoming')" />

            @if ($upcoming->isEmpty())
                <x-empty-state
                    class="mt-2"
                    :heading="__('No Days Off coming up')"
                    :text="__('A Day Off is a stretch of days when a kid, or the whole household, gets no chores.')"
                >
                    <flux:button
                        icon="plus"
                        x-on:click="$flux.modal('add-day-off').show()"
                        wire:click="openAdd"
                        >{{ __('Add a Day Off') }}</flux:button
                    >
                </x-empty-state>
            @else
                <x-list class="mt-1">
                    @foreach ($upcoming as $dayOff)
                        <x-list.item
                            modal="day-off"
                            wire:click="show({{ $dayOff->id }})"
                            wire:key="upcoming-{{ $dayOff->id }}"
                            data-test="upcoming-{{ $dayOff->id }}"
                        >
                            <x-slot:leading>
                                @if ($dayOff->kid)
                                    <x-avatar
                                        :user="$dayOff->kid"
                                        size="sm"
                                        circle
                                    />
                                @else
                                    <flux:avatar
                                        icon="home"
                                        size="sm"
                                        circle
                                    />
                                @endif
                            </x-slot:leading>
                            {{ $dayOff->whoLabel() }}
                            <x-slot:meta>{{ MetaLine::join([$dayOff->datesLabel(), $dayOff->note]) }}</x-slot:meta>
                            <x-slot:end>{{ $dayOff->covers($today) ? __('Today') : '' }}</x-slot:end>
                        </x-list.item>
                    @endforeach
                </x-list>
            @endif
        </section>

        @if ($past->isNotEmpty() || $past->currentPage() > 1)
            <section
                class="mt-12"
                data-test="past"
            >
                <x-section-band :heading="__('Past')" />
                <x-list class="mt-1">
                    @foreach ($past as $dayOff)
                        <x-list.item
                            modal="day-off"
                            wire:click="show({{ $dayOff->id }})"
                            wire:key="past-{{ $dayOff->id }}"
                            data-test="past-{{ $dayOff->id }}"
                        >
                            <x-slot:leading>
                                @if ($dayOff->kid)
                                    <x-avatar
                                        :user="$dayOff->kid"
                                        size="sm"
                                        circle
                                    />
                                @else
                                    <flux:avatar
                                        icon="home"
                                        size="sm"
                                        circle
                                    />
                                @endif
                            </x-slot:leading>
                            {{ $dayOff->whoLabel() }}
                            <x-slot:meta>{{ MetaLine::join([$dayOff->datesLabel(), $dayOff->note]) }}</x-slot:meta>
                        </x-list.item>
                    @endforeach
                </x-list>
                <flux:pagination
                    class="mt-4"
                    :paginator="$past"
                />
            </section>
        @endif
    </x-page>

    <x-drawer
        name="add-day-off"
        :heading="__('Add a Day Off')"
    >
        <x-slot:description>{{ __('No chores for them on these days, and no Perfect Day.') }}</x-slot:description>

        <x-drawer.form wire:submit="add">
            <flux:select
                wire:model.live="kidId"
                :label="__('For')"
            >
                <flux:select.option value="">{{ __('Whole household') }}</flux:select.option>
                @foreach ($kids as $kid)
                    <flux:select.option :value="$kid->id">{{ $kid->name }}</flux:select.option>
                @endforeach
            </flux:select>

            <div class="grid items-start gap-6 sm:grid-cols-2">
                <flux:input
                    type="date"
                    wire:model.live="startsOn"
                    :label="__('From')"
                    :min="$today->toDateString()"
                />
                <flux:input
                    type="date"
                    wire:model.live="endsOn"
                    :label="__('Through')"
                    :min="$startsOn ?: $today->toDateString()"
                />
            </div>

            <flux:textarea
                wire:model="note"
                :label="__('Note')"
                :description="__('Optional, such as where they’ll be.')"
                rows="2"
            />

            @if ($removes->isNotEmpty())
                <div data-test="removes">
                    <flux:text>{{ __('This covers today, so it removes these chores from today, with no Points lost:') }}</flux:text>
                    <ul class="mt-2 space-y-1 text-sm text-zinc-800 dark:text-white">
                        @foreach ($removes as $task)
                            <li
                                wire:key="removes-{{ $task->id }}"
                                data-test="removes-{{ $task->id }}"
                            >
                                {{ MetaLine::join([$task->chore->name, $task->kid->name]) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-drawer.footer>
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="add"
                    >{{ __('Add Day Off') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>

    <x-drawer
        name="day-off"
        :heading="$showing ? $showing->whoLabel() : __('Day Off')"
    >
        @if ($showing)
            <x-slot:description>{{ $showing->datesLabel() }}</x-slot:description>

            <dl class="space-y-4 text-sm">
                @if ($showing->note)
                    <div>
                        <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Note') }}</dt>
                        <dd class="mt-1 text-zinc-800 dark:text-white">{{ $showing->note }}</dd>
                    </div>
                @endif
                @if ($showing->parent)
                    <div>
                        <dt class="text-zinc-500 dark:text-zinc-400">{{ __('Added by') }}</dt>
                        <dd class="mt-1 text-zinc-800 dark:text-white">{{ $showing->parent->name }}</dd>
                    </div>
                @endif
            </dl>

            <x-drawer.footer>
                @if ($removable)
                    <x-slot:start>
                        <flux:modal.trigger name="remove-day-off">
                            <flux:button
                                variant="danger"
                                data-test="remove"
                                >{{ __('Remove') }}</flux:button
                            >
                        </flux:modal.trigger>
                    </x-slot:start>
                @endif
                <x-drawer.cancel />
            </x-drawer.footer>
        @endif
    </x-drawer>

    @if ($showing && $removable)
        <x-confirm-modal
            name="remove-day-off"
            :heading="$removeHeading"
            :confirm="__('Remove')"
            action="remove"
            variant="danger"
            :callout="$showing->covers($today) ? __('Today stays a Day Off: chores already removed from today don’t come back.') : null"
        >
            <flux:text>{{ __('Chores are created again on the days it no longer covers, as their schedules say.') }}</flux:text>
        </x-confirm-modal>
    @endif
</div>
