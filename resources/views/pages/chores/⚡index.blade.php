<?php

use App\Domain\ChoreSchedule;
use App\Domain\HouseholdClock;
use App\Domain\TaskGenerator;
use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Enums\SchedulePreset;
use App\Models\Chore;
use App\Models\Kid;
use App\Mqtt\StatePublisher;
use App\Rules\ValidRrule;
use App\Support\DayLabel;
use App\Support\MetaLine;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/*
 * Chores: the active or archived Chores, each with its schedule in words,
 * its Points and its kids (or who's up on a Rotation), and the drawer that
 * adds or edits one: its schedule preset with the next dates it falls on,
 * and for a Rotation the kids' order and who's up next. Every change
 * republishes the Chore's kids over MQTT.
 */
new #[Title('Chores')] class extends Component
{
    /** How many dates the schedule preview shows, and how many Rotation turns. */
    private const UPCOMING_DATES = 5;

    private const UPCOMING_TURNS = 4;

    #[Url(except: 'active')]
    public string $show = 'active';

    #[Url(except: '')]
    public string $search = '';

    #[Locked]
    public ?int $editingId = null;

    public string $name = '';

    public int|string $points = 1;

    public int|string $missedPenalty = 0;

    public string $preset = 'every_day';

    /** @var list<string> the weekly preset's RRULE day codes */
    public array $days = [];

    public string $rrule = '';

    public string $dueWindow = 'same_day';

    public string $assignmentMode = 'each';

    public ?string $rotationPeriod = 'per_week';

    public ?string $rotationAnchor = null;

    /** @var list<string> the listed kids' ids, as the checkboxes send them; for a Rotation, in its order */
    public array $kids = [];

    public function create(HouseholdClock $clock): void
    {
        $this->reset('editingId', 'name', 'points', 'missedPenalty', 'preset', 'days', 'rrule', 'dueWindow', 'assignmentMode', 'rotationPeriod', 'kids');
        $this->rotationAnchor = $clock->today()->toDateString();
        $this->resetValidation();
    }

    public function edit(int $choreId, HouseholdClock $clock): void
    {
        $chore = Chore::with('kids')->findOrFail($choreId);
        $schedule = $chore->schedule();

        $this->editingId = $chore->id;
        $this->name = $chore->name;
        $this->points = $chore->points;
        $this->missedPenalty = $chore->missed_penalty;
        $this->preset = $schedule->preset->value;
        $this->days = $schedule->preset === SchedulePreset::Weekly ? $schedule->days : [];
        $this->rrule = $schedule->preset === SchedulePreset::Custom ? $chore->rrule : '';
        $this->dueWindow = $chore->due_window->value;
        $this->assignmentMode = $chore->assignment_mode->value;
        $this->rotationPeriod = $chore->rotation_period?->value ?? RotationPeriod::PerWeek->value;
        $this->rotationAnchor = ($chore->rotation_anchor ?? $clock->today())->toDateString();
        $this->kids = $chore->kids->map(fn (Kid $kid) => (string) $kid->id)->all();
        $this->resetValidation();
    }

    public function save(StatePublisher $publisher): void
    {
        $this->validate($this->rules());

        $chore = $this->editingId ? Chore::with('kids')->findOrFail($this->editingId) : new Chore;
        $before = $chore->exists ? $chore->kids->pluck('id')->all() : [];
        $rotation = $this->assignmentMode === AssignmentMode::Rotation->value;

        $kids = $rotation
            ? $this->kidIds()
            : Kid::whereKey($this->kidIds())->orderBy('sort_order')->orderBy('name')->pluck('id')->all();

        DB::transaction(function () use ($chore, $rotation, $kids) {
            $chore->fill([
                'name' => $this->name,
                'points' => (int) $this->points,
                'missed_penalty' => (int) $this->missedPenalty,
                'rrule' => $this->schedule()->rrule,
                'due_window' => $this->dueWindow,
                'assignment_mode' => $this->assignmentMode,
                'rotation_period' => $rotation ? $this->rotationPeriod : null,
                'rotation_anchor' => $rotation ? $this->rotationAnchor : null,
            ])->save();

            $chore->assignKids($kids);
        });

        $publisher->publishKids(array_values(array_unique([...$before, ...$kids])));

        Flux::modal('chore')->close();
        Flux::toast(__('Saved :chore.', ['chore' => $chore->name]), variant: 'success');
        $this->reset('editingId');
    }

    public function archive(StatePublisher $publisher): void
    {
        $this->setArchived(true, $publisher);
        Flux::modal('archive-chore')->close();
    }

    public function unarchive(StatePublisher $publisher): void
    {
        $this->setArchived(false, $publisher);
    }

    /** The drop handler for the Rotation's drag-to-reorder kid list. */
    public function reorder(string $key, int $position): void
    {
        $kids = array_values(array_filter($this->kidIds(), fn (int $id) => $id !== (int) $key));
        array_splice($kids, max(0, min($position, count($kids))), 0, [(int) $key]);

        $this->kids = array_map(strval(...), $kids);
    }

    public function addToRotation(int $kidId): void
    {
        if (Kid::active()->whereKey($kidId)->exists() && ! in_array($kidId, $this->kidIds(), true)) {
            $this->kids = [...$this->kids, (string) $kidId];
        }
    }

    public function removeFromRotation(int $kidId): void
    {
        $this->kids = array_values(array_filter($this->kids, fn (string $id) => $id !== (string) $kidId));
    }

    public function with(HouseholdClock $clock, TaskGenerator $generator): array
    {
        $today = $clock->today();

        $chores = Chore::query()
            ->when($this->show === 'archived', fn ($query) => $query->whereNotNull('archived_at'), fn ($query) => $query->active())
            ->when($this->search !== '', fn ($query) => $query->where('name', 'like', '%'.$this->search.'%'))
            ->with('kids')
            ->orderBy('name')
            ->get();

        $editing = $this->editingId ? Chore::find($this->editingId) : null;
        $schedule = $this->schedule();
        $draft = $schedule ? $this->draft($schedule, $editing?->starts_on ?? $today) : null;
        $rotation = $this->assignmentMode === AssignmentMode::Rotation->value;
        $rotationKids = Kid::whereKey($this->kidIds())->get()->sortBy(fn (Kid $kid) => array_search($kid->id, $this->kidIds(), true))->values();

        return [
            'chores' => $chores,
            'schedules' => $chores->mapWithKeys(fn (Chore $chore) => [$chore->id => $chore->schedule()->inWords()]),
            'who' => $chores->mapWithKeys(fn (Chore $chore) => [$chore->id => $this->who($chore, $generator, $today)]),
            'householdKids' => Kid::active()->get(),
            'rotationKids' => $rotationKids,
            'editing' => $editing,
            'upcomingDates' => $draft ? $schedule->upcoming($draft->starts_on, $today, self::UPCOMING_DATES) : [],
            'turns' => $draft && $rotation && $draft->rotation_period && $draft->rotation_anchor
                ? $generator->upcomingTurns($draft->setRelation('kids', $rotationKids), $today, self::UPCOMING_TURNS)
                : [],
        ];
    }

    /** @return array<string, array<int, mixed>> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'points' => ['required', 'integer', 'min:0', 'max:1000'],
            'missedPenalty' => ['required', 'integer', 'min:0', 'max:1000'],
            'preset' => ['required', Rule::enum(SchedulePreset::class)],
            'days' => ['exclude_unless:preset,weekly', 'required', 'array'],
            'days.*' => ['exclude_unless:preset,weekly', Rule::in(ChoreSchedule::DAYS)],
            'rrule' => ['exclude_unless:preset,custom', 'required', 'string', 'max:255', new ValidRrule],
            'dueWindow' => ['required', Rule::enum(DueWindow::class)],
            'assignmentMode' => ['required', Rule::enum(AssignmentMode::class)],
            'rotationPeriod' => ['required_if:assignmentMode,rotation', 'nullable', Rule::enum(RotationPeriod::class)],
            'rotationAnchor' => ['required_if:assignmentMode,rotation', 'nullable', 'date_format:Y-m-d'],
            'kids' => ['array', 'max:50'],
            'kids.*' => ['integer', Rule::exists('kids', 'id')],
        ];
    }

    /** The schedule the form describes, or null while it doesn't make one. */
    private function schedule(): ?ChoreSchedule
    {
        try {
            return match (SchedulePreset::tryFrom($this->preset)) {
                SchedulePreset::EveryDay => ChoreSchedule::everyDay(),
                SchedulePreset::Weekdays => ChoreSchedule::weekdays(),
                SchedulePreset::Weekly => ChoreSchedule::weeklyOn(array_values($this->days)),
                SchedulePreset::Custom => ChoreSchedule::fromRrule(trim($this->rrule)),
                null => null,
            };
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** An unsaved Chore as the form stands, for its previews. */
    private function draft(ChoreSchedule $schedule, CarbonImmutable $startsOn): Chore
    {
        $anchor = $this->rotationAnchor && CarbonImmutable::canBeCreatedFromFormat($this->rotationAnchor, 'Y-m-d')
            ? $this->rotationAnchor
            : null;

        return new Chore([
            'rrule' => $schedule->rrule,
            'starts_on' => $startsOn,
            'rotation_period' => RotationPeriod::tryFrom((string) $this->rotationPeriod),
            'rotation_anchor' => $anchor,
        ]);
    }

    /** Who a Chore belongs to, as its row says it: its kids, or its Rotation and who's up. */
    private function who(Chore $chore, TaskGenerator $generator, CarbonImmutable $today): ?string
    {
        $names = $chore->kids->pluck('name')->join(', ');

        if ($chore->assignment_mode !== AssignmentMode::Rotation) {
            return $names !== '' ? $names : __('No kids');
        }

        $up = $generator->whoIsUp($chore, $today);

        return MetaLine::join([
            __('Rotation: :kids', ['kids' => $names !== '' ? $names : __('no kids')]),
            $up ? __(':kid’s up', ['kid' => $up->name]) : null,
        ]);
    }

    /** @return list<int> */
    private function kidIds(): array
    {
        return array_values(array_map(intval(...), $this->kids));
    }

    private function setArchived(bool $archived, StatePublisher $publisher): void
    {
        $chore = Chore::with('kids')->findOrFail($this->editingId);
        $archived ? $chore->archive() : $chore->unarchive();

        $publisher->publishKids($chore->kids->pluck('id')->all());

        Flux::modal('chore')->close();
        Flux::toast($archived ? __('Archived :chore.', ['chore' => $chore->name]) : __('Unarchived :chore.', ['chore' => $chore->name]));
        $this->reset('editingId');
    }
};
?>

<div>
    <x-page>
        <x-slot:header>
            <x-page-header
                :title="__('Chores')"
                :meta="__('What each kid does, when, and what it pays.')"
            >
                <x-slot:action>
                    <x-action-button
                        icon="plus"
                        x-on:click="$flux.modal('chore').show()"
                        wire:click="create"
                        data-test="add-chore"
                        >{{ __('Add a chore') }}</x-action-button
                    >
                </x-slot:action>
            </x-page-header>
        </x-slot:header>

        @if ($chores->isEmpty() && $show === 'active' && $search === '')
            <x-empty-state
                :heading="__('No chores yet')"
                :text="__('Each chore you set up is listed here, with when it happens, who it belongs to and what it pays.')"
            >
                <flux:button
                    size="sm"
                    icon="plus"
                    x-on:click="$flux.modal('chore').show()"
                    wire:click="create"
                    >{{ __('Add a chore') }}</flux:button
                >
            </x-empty-state>
        @else
            <x-toolbar
                :search="__('Search chores')"
                search:wire:model.live.debounce="search"
                search:clearable
            >
                <x-slot:filters>
                    <flux:menu.group :heading="__('Show')">
                        <flux:menu.radio.group wire:model.live="show">
                            <flux:menu.radio value="active">{{ __('Active') }}</flux:menu.radio>
                            <flux:menu.radio value="archived">{{ __('Archived') }}</flux:menu.radio>
                        </flux:menu.radio.group>
                    </flux:menu.group>
                </x-slot:filters>

                @if ($show === 'archived')
                    <x-slot:chips>
                        <x-toolbar.chip wire:click="$set('show', 'active')">{{ __('Archived') }}</x-toolbar.chip>
                    </x-slot:chips>
                @endif
            </x-toolbar>

            @if ($chores->isEmpty())
                <x-empty-state
                    class="mt-6"
                    :heading="$search !== '' ? __('Nothing matches “:search”', ['search' => $search]) : __('No archived chores')"
                    :text="$search !== '' ? null : __('A chore you archive is kept here, and makes no more chores for the kids until it’s unarchived.')"
                >
                    @if ($search !== '')
                        <flux:button
                            size="sm"
                            wire:click="$set('search', '')"
                            >{{ __('Clear the search') }}</flux:button
                        >
                    @endif
                </x-empty-state>
            @else
                <flux:table
                    bleed
                    class="mt-4"
                >
                    <flux:table.columns>
                        <flux:table.column>{{ __('Chore') }}</flux:table.column>
                        <flux:table.column class="max-sm:hidden">{{ __('Schedule') }}</flux:table.column>
                        <flux:table.column class="max-sm:hidden">{{ __('Who') }}</flux:table.column>
                        <flux:table.column align="end">{{ __('Points') }}</flux:table.column>
                        <flux:table.column class="w-8" />
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach ($chores as $chore)
                            <x-link-row
                                wire:key="chore-{{ $chore->id }}"
                                data-test="chore-{{ $chore->id }}"
                            >
                                <flux:table.cell class="max-w-0 sm:max-w-none">
                                    <span class="flex items-center gap-2">
                                        <x-row-link
                                            modal="chore"
                                            wire:click="edit({{ $chore->id }})"
                                            class="truncate"
                                            >{{ $chore->name }}</x-row-link
                                        >
                                        <x-status-badge :for="$chore" />
                                    </span>
                                    <p class="truncate text-xs/5 text-zinc-500 sm:hidden dark:text-zinc-400">
                                        {{ MetaLine::join([$schedules[$chore->id], $who[$chore->id]]) }}
                                    </p>
                                </flux:table.cell>
                                <flux:table.cell class="max-sm:hidden">{{ $schedules[$chore->id] }}</flux:table.cell>
                                <flux:table.cell class="max-sm:hidden">{{ $who[$chore->id] }}</flux:table.cell>
                                <flux:table.cell
                                    variant="strong"
                                    align="end"
                                    class="tabular-nums"
                                    >{{ trans_choice(':count pt|:count pts', $chore->points) }}</flux:table.cell
                                >
                            </x-link-row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        @endif
    </x-page>

    <x-drawer
        name="chore"
        :heading="$editing ? $editing->name : __('Add a chore')"
    >
        @if ($editing)
            <x-slot:description>
                {{ MetaLine::join([$editing->archived_at ? __('Archived') : null, __('Changes apply to chores from today on.')]) }}
            </x-slot:description>
        @endif

        <x-drawer.form wire:submit="save">
            <flux:input
                wire:model="name"
                :label="__('Name')"
                :description="__('As it shows on the Board.')"
                data-test="name"
            />

            <div class="grid grid-cols-1 items-start gap-6 sm:grid-cols-2">
                <flux:input
                    type="number"
                    min="0"
                    max="1000"
                    wire:model="points"
                    :label="__('Points')"
                />
                <flux:input
                    type="number"
                    min="0"
                    max="1000"
                    wire:model="missedPenalty"
                    :label="__('Missed Penalty')"
                    :description="__('Points lost when it’s Missed.')"
                />
            </div>

            <flux:radio.group
                wire:model.live="preset"
                :label="__('Schedule')"
            >
                @foreach (SchedulePreset::cases() as $choice)
                    <flux:radio
                        :value="$choice->value"
                        :label="__($choice->label())"
                    />
                @endforeach
            </flux:radio.group>

            @if ($preset === SchedulePreset::Weekly->value)
                <flux:checkbox.group
                    wire:model.live="days"
                    variant="pills"
                    :label="__('On')"
                >
                    @foreach (ChoreSchedule::DAYS as $day)
                        <flux:checkbox
                            :value="$day"
                            :label="__(ucfirst(strtolower($day)))"
                        />
                    @endforeach
                </flux:checkbox.group>
            @endif

            @if ($preset === SchedulePreset::Custom->value)
                <flux:input
                    wire:model.live.debounce="rrule"
                    :label="__('RRULE')"
                    :description="__('A recurrence rule without DTSTART, such as FREQ=MONTHLY;BYMONTHDAY=1.')"
                    placeholder="FREQ=DAILY;INTERVAL=2"
                    data-test="rrule"
                />
            @endif

            <div data-test="upcoming-dates">
                <flux:text class="text-sm">
                    @if ($upcomingDates === [])
                        {{ __('No dates yet: finish the schedule to see when it falls.') }}
                    @else
                        {{ __('Next: :dates', ['dates' => collect($upcomingDates)->map(fn ($date) => DayLabel::for($date))->join(', ')]) }}
                    @endif
                </flux:text>
            </div>

            <flux:radio.group
                wire:model="dueWindow"
                :label="__('Due Window')"
                :description="__('How long each one stays open.')"
            >
                @foreach (DueWindow::cases() as $choice)
                    <flux:radio
                        :value="$choice->value"
                        :label="__($choice->label())"
                    />
                @endforeach
            </flux:radio.group>

            <flux:radio.group
                wire:model.live="assignmentMode"
                variant="segmented"
                :label="__('Assignment Mode')"
            >
                @foreach (AssignmentMode::cases() as $choice)
                    <flux:radio
                        :value="$choice->value"
                        :label="__($choice->label())"
                    />
                @endforeach
            </flux:radio.group>

            @if ($assignmentMode === AssignmentMode::Each->value)
                <flux:checkbox.group
                    wire:model="kids"
                    :label="__('Kids')"
                    :description="__('Each kid ticked gets their own.')"
                >
                    @foreach ($householdKids as $kid)
                        <flux:checkbox
                            :value="$kid->id"
                            :label="$kid->name"
                            wire:key="each-{{ $kid->id }}"
                        />
                    @endforeach
                </flux:checkbox.group>
            @else
                <div class="grid grid-cols-1 items-start gap-6 sm:grid-cols-2">
                    <flux:radio.group
                        wire:model.live="rotationPeriod"
                        :label="__('Turns change')"
                    >
                        @foreach (RotationPeriod::cases() as $choice)
                            <flux:radio
                                :value="$choice->value"
                                :label="__($choice->label())"
                            />
                        @endforeach
                    </flux:radio.group>
                    <flux:input
                        type="date"
                        wire:model.live="rotationAnchor"
                        :label="__('Anchor date')"
                        :description="__('The first kid is up on this date.')"
                    />
                </div>

                <x-attachments
                    wire:sort="reorder"
                    data-test="rotation"
                >
                    <x-attachments.band
                        :heading="__('Rotation')"
                        wire:sort:ignore
                    >
                        <flux:dropdown
                            position="bottom"
                            align="end"
                        >
                            <flux:button
                                size="xs"
                                icon="plus"
                                :aria-label="__('Add a kid to the Rotation')"
                                >{{ __('Kid') }}</flux:button
                            >
                            <flux:menu>
                                @forelse ($householdKids->reject(fn ($kid) => $rotationKids->contains('id', $kid->id)) as $kid)
                                    <flux:menu.item wire:click="addToRotation({{ $kid->id }})">{{ $kid->name }}</flux:menu.item>
                                @empty
                                    <flux:menu.item disabled>{{ __('Every kid is on it') }}</flux:menu.item>
                                @endforelse
                            </flux:menu>
                        </flux:dropdown>
                    </x-attachments.band>

                    @forelse ($rotationKids as $kid)
                        <x-attachments.item
                            wire:key="rotation-{{ $kid->id }}"
                            wire:sort:item="{{ $kid->id }}"
                            data-test="rotation-kid-{{ $kid->id }}"
                        >
                            <x-slot:leading>
                                <x-drag-handle wire:sort:handle />
                                <x-avatar
                                    :user="$kid"
                                    size="xs"
                                    circle
                                />
                            </x-slot:leading>
                            {{ $kid->name }}
                            <x-slot:action>
                                <flux:link
                                    as="button"
                                    :accent="false"
                                    wire:click="removeFromRotation({{ $kid->id }})"
                                    >{{ __('Remove') }}</flux:link
                                >
                            </x-slot:action>
                        </x-attachments.item>
                    @empty
                        <li
                            class="px-4 py-4 text-sm text-zinc-500 dark:text-zinc-400"
                            wire:sort:ignore
                        >
                            {{ __('No kids yet. Add the kids who take turns, in order.') }}
                        </li>
                    @endforelse
                </x-attachments>

                @if ($turns !== [])
                    <div data-test="turns">
                        <flux:heading size="sm">{{ __('Who’s up') }}</flux:heading>
                        <ul class="mt-2 space-y-1 text-sm text-zinc-600 dark:text-zinc-300">
                            @foreach ($turns as $index => $turn)
                                <li wire:key="turn-{{ $index }}">
                                    {{ MetaLine::join([
                                        $rotationPeriod === RotationPeriod::PerWeek->value
                                            ? ($index === 0 ? __('This week') : __('Week of :date', ['date' => $turn['date']->format('M j')]))
                                            : DayLabel::for($turn['date']),
                                        $turn['kid']?->name ?? __('Nobody'),
                                    ]) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endif

            <x-drawer.footer>
                @if ($editing)
                    <x-slot:start>
                        @if ($editing->archived_at)
                            <flux:button
                                variant="ghost"
                                wire:click="unarchive"
                                data-test="unarchive"
                                >{{ __('Unarchive') }}</flux:button
                            >
                        @else
                            <x-danger-button
                                x-on:click="$flux.modal('archive-chore').show()"
                                data-test="archive"
                                >{{ __('Archive') }}</x-danger-button
                            >
                        @endif
                    </x-slot:start>
                @endif
                <x-drawer.cancel />
                <flux:button
                    type="submit"
                    variant="primary"
                    data-test="save"
                    >{{ __('Save chore') }}</flux:button
                >
            </x-drawer.footer>
        </x-drawer.form>
    </x-drawer>

    <x-confirm-modal
        name="archive-chore"
        :heading="__('Archive “:chore”?', ['chore' => $editing?->name])"
        :confirm="__('Archive')"
        action="archive"
        variant="danger"
        :callout="__('Chores it already made stay as they are.')"
    >
        <flux:text>{{ __('It makes no more chores for the kids until it’s unarchived.') }}</flux:text>
    </x-confirm-modal>
</div>
