<?php

namespace App\Models;

use App\Domain\ChoreSchedule;
use App\Domain\HouseholdClock;
use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use App\Rules\ValidRrule;
use Carbon\CarbonImmutable;
use Database\Factories\ChoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;
use RRule\RRule;

/**
 * The standing definition of a recurring job. Its Tasks snapshot what it pays,
 * so editing it affects future Tasks only; it is archived, never deleted.
 *
 * @property CarbonImmutable $starts_on the RRULE's DTSTART
 * @property ?CarbonImmutable $rotation_anchor
 */
#[Fillable([
    'name', 'points', 'missed_penalty', 'rrule', 'starts_on', 'due_window',
    'assignment_mode', 'rotation_period', 'rotation_anchor', 'archived_at',
])]
class Chore extends Model
{
    /** @use HasFactory<ChoreFactory> */
    use HasFactory;

    protected $attributes = [
        'missed_penalty' => 0,
    ];

    /** @return array<string, array<int, mixed>> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'points' => ['required', 'integer', 'min:0'],
            'missed_penalty' => ['sometimes', 'integer', 'min:0'],
            'rrule' => ['required', 'string', new ValidRrule],
            'starts_on' => ['sometimes', 'date_format:Y-m-d'],
            'due_window' => ['required', Rule::enum(DueWindow::class)],
            'assignment_mode' => ['required', Rule::enum(AssignmentMode::class)],
            'rotation_period' => ['required_if:assignment_mode,rotation', 'nullable', Rule::enum(RotationPeriod::class)],
            'rotation_anchor' => ['required_if:assignment_mode,rotation', 'nullable', 'date_format:Y-m-d'],
        ];
    }

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'missed_penalty' => 'integer',
            'starts_on' => 'immutable_date',
            'rotation_anchor' => 'immutable_date',
            'due_window' => DueWindow::class,
            'assignment_mode' => AssignmentMode::class,
            'rotation_period' => RotationPeriod::class,
            'archived_at' => 'immutable_datetime',
        ];
    }

    /**
     * The listed Kids, in Rotation order.
     *
     * @return BelongsToMany<Kid, $this>
     */
    public function kids(): BelongsToMany
    {
        return $this->belongsToMany(Kid::class)->withPivot('position')->orderByPivot('position');
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * Lists these Kids on the Chore, in this order (the Rotation order).
     *
     * @param  iterable<Kid|int>  $kids
     */
    public function assignKids(iterable $kids): static
    {
        $positions = [];
        foreach (array_values(collect($kids)->all()) as $position => $kid) {
            $positions[$kid instanceof Kid ? $kid->id : $kid] = ['position' => $position];
        }

        $this->kids()->sync($positions);
        $this->unsetRelation('kids');

        return $this;
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function archive(): void
    {
        $this->update(['archived_at' => CarbonImmutable::now()]);
    }

    public function unarchive(): void
    {
        $this->update(['archived_at' => null]);
    }

    public function schedule(): ChoreSchedule
    {
        return ChoreSchedule::fromRrule($this->rrule);
    }

    /** @param  Builder<Chore>  $query */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /** The RRULE evaluated on floating dates (UTC midnight), so DST never shifts an occurrence. */
    public function recurrence(): RRule
    {
        return ChoreSchedule::parse($this->rrule, $this->starts_on);
    }

    public function occursOn(CarbonImmutable $date): bool
    {
        return $this->recurrence()->occursAt($date->format('Y-m-d'));
    }

    public function nextOccurrenceAfter(CarbonImmutable $date): ?CarbonImmutable
    {
        $next = $this->recurrence()->getOccurrencesAfter($date->format('Y-m-d'), false, 1);

        return $next === [] ? null : HouseholdClock::date($next[0]->format('Y-m-d'));
    }

    /**
     * A Chore starts on the household date it was created unless told otherwise,
     * and its RRULE must parse before it is stored.
     */
    protected static function booted(): void
    {
        static::saving(function (Chore $chore) {
            $chore->starts_on ??= app(HouseholdClock::class)->today();
            ChoreSchedule::parse($chore->rrule, $chore->starts_on);
        });
    }
}
