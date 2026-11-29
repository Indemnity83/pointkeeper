<?php

use App\Domain\DaysOff;
use App\Domain\HouseholdClock;
use App\Domain\TaskOutcomeRefused;
use App\Domain\TaskOutcomes;
use App\Enums\TaskStatus;
use App\Models\Kid;
use App\Models\Task;
use App\Mqtt\StatePublisher;
use App\Support\DayLabel;
use App\Support\MetaLine;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/*
 * The Parent Admin's home: each kid's balance and today's Tasks (carried
 * ones marked), completed on a kid's behalf or corrected, and the last
 * seven household dates' Tasks, each correctable. Every change republishes
 * the kid over MQTT.
 */
new #[Title('Today')] class extends Component
{
    /** How many household dates before today Recent days reaches back. */
    private const RECENT_DAYS = 7;

    #[Locked]
    public ?int $correctingId = null;

    public string $outcome = '';

    public string $note = '';

    public function complete(int $taskId, TaskOutcomes $outcomes, StatePublisher $publisher): void
    {
        try {
            $kid = $outcomes->complete($this->task($taskId));
        } catch (TaskOutcomeRefused) {
            Flux::toast(__('That chore was Missed. Correct it instead.'), variant: 'warning');

            return;
        }

        if ($kid) {
            $publisher->publishKids([$kid->id]);
        }
    }

    public function openCorrection(int $taskId): void
    {
        $task = $this->task($taskId);

        $this->correctingId = $task->id;
        $this->outcome = $task->correctionOutcomes()[0]->value;
        $this->note = '';
        $this->resetValidation();
    }

    public function correct(TaskOutcomes $outcomes, StatePublisher $publisher): void
    {
        $task = $this->task($this->correctingId);

        $this->validate([
            'outcome' => ['required', Rule::in(array_map(fn (TaskStatus $outcome) => $outcome->value, $task->correctionOutcomes()))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $kid = $outcomes->correct($task, TaskStatus::from($this->outcome), auth()->user(), filled($this->note) ? $this->note : null);

        if ($kid) {
            $publisher->publishKids([$kid->id]);
        }

        $this->reset('correctingId', 'outcome', 'note');
        Flux::modal('correction')->close();
    }

    public function with(HouseholdClock $clock, DaysOff $daysOff, TaskOutcomes $outcomes): array
    {
        $today = $clock->today();

        $kids = Kid::active()->withBalance()
            ->with(['tasks' => fn ($query) => $query->showingOn($today)->with('chore')->orderBy('household_date')->orderBy('id')])
            ->get();

        $recentDays = Task::between($today->subDays(self::RECENT_DAYS), $today)
            ->with('chore', 'kid')
            ->orderByDesc('household_date')->orderBy('kid_id')->orderBy('id')
            ->get()
            ->groupBy(fn (Task $task) => $task->household_date->toDateString());

        $correcting = $this->correctingId ? $this->task($this->correctingId)->load('chore', 'kid') : null;

        return [
            'today' => $today,
            'kids' => $kids,
            'offToday' => $kids->mapWithKeys(fn (Kid $kid) => [$kid->id => $daysOff->isOff($kid, $today)]),
            'recentDays' => $recentDays,
            'correcting' => $correcting,
            'correctionEffect' => $correcting ? $this->correctionEffect($correcting, $outcomes) : null,
        ];
    }

    /** What the chosen Correction does to the kid's balance, as a sentence. */
    private function correctionEffect(Task $task, TaskOutcomes $outcomes): ?string
    {
        $outcome = TaskStatus::tryFrom($this->outcome);

        if ($outcome === null) {
            return null;
        }

        $effect = $outcomes->correctionEffect($task, $outcome);
        $balance = $task->kid->balance() + $effect;

        return match (true) {
            $effect > 0 => __(':kid’s balance goes up :points, to :balance.', ['kid' => $task->kid->name, 'points' => trans_choice(':count point|:count points', $effect), 'balance' => $balance]),
            $effect < 0 => __(':kid’s balance goes down :points, to :balance.', ['kid' => $task->kid->name, 'points' => trans_choice(':count point|:count points', -$effect), 'balance' => $balance]),
            default => __(':kid’s balance doesn’t change.', ['kid' => $task->kid->name]),
        };
    }

    /** A Task this page shows: today's and carried ones, and Recent days'. */
    private function task(?int $id): Task
    {
        $today = app(HouseholdClock::class)->today();

        return Task::query()
            ->where(fn (Builder $query) => $query
                ->showingOn($today)
                ->orWhere(fn (Builder $query) => $query->between($today->subDays(self::RECENT_DAYS), $today)))
            ->findOrFail($id);
    }
};
?>

<div>
    <x-page>
        <x-slot:header>
            <x-page-header
                :title="__('Today')"
                :meta="$today->format('l, F j')"
            />
        </x-slot:header>

        @if ($kids->isEmpty())
            <x-empty-state
                :heading="__('No kids yet')"
                :text="__('Each kid shows here with their balance and today’s chores, once they’re added on Kids.')"
            />
        @else
            <div class="space-y-10">
                @foreach ($kids as $kid)
                    <section
                        wire:key="kid-{{ $kid->id }}"
                        data-test="kid-{{ $kid->id }}"
                    >
                        <div class="flex items-center justify-between gap-4 px-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-avatar
                                    :user="$kid"
                                    circle
                                />
                                <flux:heading
                                    size="lg"
                                    level="2"
                                    class="truncate"
                                    >{{ $kid->name }}</flux:heading
                                >
                                <x-status-badge :for="$kid" />
                            </div>
                            <flux:heading
                                size="lg"
                                class="shrink-0 tabular-nums"
                                data-test="balance-{{ $kid->id }}"
                                >{{ trans_choice(':count pt|:count pts', $kid->balance()) }}</flux:heading
                            >
                        </div>

                        @if ($kid->tasks->isEmpty())
                            <flux:text class="mt-2 px-3">
                                {{ $offToday[$kid->id] ? __('On a Day Off today.') : __('No chores today.') }}
                            </flux:text>
                        @else
                            <x-list class="mt-2">
                                @foreach ($kid->tasks as $task)
                                    <x-list.item
                                        modal="correction"
                                        wire:click="openCorrection({{ $task->id }})"
                                        wire:key="task-{{ $task->id }}"
                                        data-test="task-{{ $task->id }}"
                                        :data-carried="$task->isCarriedOn($today)"
                                    >
                                        {{ $task->chore->name }}
                                        <x-slot:meta>
                                            {{ MetaLine::join([
                                                trans_choice(':count pt|:count pts', $task->points),
                                                $task->isCarriedOn($today) ? __('From :date', ['date' => DayLabel::for($task->household_date)]) : null,
                                            ]) }}
                                        </x-slot:meta>
                                        <x-slot:end>
                                            <span class="flex items-center gap-3">
                                                @if ($task->status === TaskStatus::Open)
                                                    <flux:button
                                                        size="xs"
                                                        class="relative z-10"
                                                        wire:click.stop="complete({{ $task->id }})"
                                                        data-test="complete-{{ $task->id }}"
                                                        >{{ __('Complete') }}</flux:button
                                                    >
                                                @endif
                                                <x-status-dot :for="$task->status" />
                                            </span>
                                        </x-slot:end>
                                    </x-list.item>
                                @endforeach
                            </x-list>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif

        <section
            class="mt-12"
            data-test="recent-days"
        >
            <x-section-heading
                :heading="__('Recent days')"
                :description="__('The last week’s chores. Open one to correct it.')"
            />

            @forelse ($recentDays as $date => $tasks)
                <div
                    class="mt-6"
                    wire:key="day-{{ $date }}"
                >
                    <x-section-band :heading="$tasks->first()->household_date->format('l, M j')" />
                    <x-list class="mt-1">
                        @foreach ($tasks as $task)
                            <x-list.item
                                modal="correction"
                                wire:click="openCorrection({{ $task->id }})"
                                wire:key="recent-{{ $task->id }}"
                                data-test="recent-{{ $task->id }}"
                            >
                                <x-slot:leading>
                                    <x-avatar
                                        :user="$task->kid"
                                        size="xs"
                                        circle
                                    />
                                </x-slot:leading>
                                {{ $task->chore->name }}
                                <x-slot:meta>
                                    {{ MetaLine::join([$task->kid->name, trans_choice(':count pt|:count pts', $task->points)]) }}
                                </x-slot:meta>
                                <x-slot:end><x-status-dot :for="$task->status" /></x-slot:end>
                            </x-list.item>
                        @endforeach
                    </x-list>
                </div>
            @empty
                <x-empty-state
                    class="mt-6"
                    :heading="__('Nothing in the last week')"
                    :text="__('Each day’s chores show here for a week after the day ends, to correct if they were marked wrong.')"
                />
            @endforelse
        </section>
    </x-page>

    <x-drawer
        name="correction"
        :heading="$correcting ? __('Correct “:chore”', ['chore' => $correcting->chore->name]) : __('Correct a chore')"
    >
        @if ($correcting)
            <x-slot:description>
                {{ MetaLine::join([$correcting->kid->name, $correcting->household_date->format('l, M j'), $correcting->status->label()]) }}
            </x-slot:description>

            <x-drawer.form wire:submit="correct">
                <flux:radio.group
                    wire:model.live="outcome"
                    :label="__('Mark it')"
                >
                    @foreach ($correcting->correctionOutcomes() as $choice)
                        <flux:radio
                            :value="$choice->value"
                            :label="$choice->label()"
                        />
                    @endforeach
                </flux:radio.group>

                <flux:text data-test="correction-effect">{{ $correctionEffect }}</flux:text>

                <flux:textarea
                    wire:model="note"
                    :label="__('Note')"
                    :description="__('Optional. Kept with the Correction on the kid’s Ledger.')"
                    rows="3"
                />

                <x-drawer.footer>
                    <x-drawer.cancel />
                    <flux:button
                        type="submit"
                        variant="primary"
                        data-test="correct"
                        >{{ __('Correct') }}</flux:button
                    >
                </x-drawer.footer>
            </x-drawer.form>
        @endif
    </x-drawer>
</div>
