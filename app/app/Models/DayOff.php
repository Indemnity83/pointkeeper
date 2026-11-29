<?php

namespace App\Models;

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
