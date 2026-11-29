<?php

namespace App\Models;

use App\Domain\HouseholdClock;
use Carbon\CarbonImmutable;
use Database\Factories\DayOffFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An inclusive range of household dates on which one Kid, or the whole
 * household when kid_id is null, gets no Tasks. Create one through
 * App\Domain\DaysOff, which also clears today's open Tasks.
 *
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 */
#[Fillable(['kid_id', 'starts_on', 'ends_on', 'note', 'parent_id'])]
class DayOff extends Model
{
    /** @use HasFactory<DayOffFactory> */
    use HasFactory;

    protected $table = 'days_off';

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<Kid, $this> */
    public function kid(): BelongsTo
    {
        return $this->belongsTo(Kid::class);
    }

    /** @return BelongsTo<HouseholdParent, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(HouseholdParent::class);
    }

    public function covers(CarbonImmutable $date): bool
    {
        return $date->betweenIncluded($this->starts_on, $this->ends_on);
    }

    /** Who it is for: the Kid's name, or the whole household. */
    public function whoLabel(): string
    {
        return $this->kid?->name ?? __('Whole household');
    }

    /**
     * The Kids it takes off: its Kid, or every active Kid for the household.
     *
     * @return list<int>
     */
    public function kidIds(): array
    {
        return $this->kid_id !== null ? [$this->kid_id] : Kid::active()->pluck('id')->all();
    }

    /** Its dates, as one date or a range ("Dec 24 – Dec 26"). */
    public function datesLabel(): string
    {
        $year = app(HouseholdClock::class)->today()->year;
        $format = fn (CarbonImmutable $date) => $date->format($date->year === $year ? 'D, M j' : 'D, M j, Y');

        return $this->starts_on->equalTo($this->ends_on)
            ? $format($this->starts_on)
            : $format($this->starts_on).' – '.$format($this->ends_on);
    }

    /** Whether any of it is left after the date, so a parent may still remove it. */
    public function isRemovableOn(CarbonImmutable $today): bool
    {
        return $this->ends_on->greaterThan($today);
    }

    /** @param  Builder<DayOff>  $query */
    #[Scope]
    protected function covering(Builder $query, CarbonImmutable $date): void
    {
        $query->whereDate('starts_on', '<=', $date)->whereDate('ends_on', '>=', $date);
    }

    /**
     * The Kid's own Days Off and the household's.
     *
     * @param  Builder<DayOff>  $query
     */
    #[Scope]
    protected function applyingTo(Builder $query, Kid $kid): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('kid_id')->orWhere('kid_id', $kid->id));
    }
}
