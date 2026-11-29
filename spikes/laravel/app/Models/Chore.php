<?php

namespace App\Models;

use App\Enums\AssignmentMode;
use App\Enums\DueWindow;
use App\Enums\RotationPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RRule\RRule;

class Chore extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'starts_on' => 'immutable_date',
            'rotation_anchor' => 'immutable_date',
            'kid_ids' => 'array',
            'due_window' => DueWindow::class,
            'assignment_mode' => AssignmentMode::class,
            'rotation_period' => RotationPeriod::class,
        ];
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /** Ordered kid ids (the Rotation order when assignment_mode = rotation). */
    public function kidIds(): array
    {
        return array_values(array_map('intval', $this->kid_ids ?? []));
    }

    /**
     * The RRULE evaluated on floating dates (UTC midnight), so DST never shifts an occurrence.
     */
    public function recurrence(): RRule
    {
        return new RRule('DTSTART:'.$this->starts_on->format('Ymd')."\nRRULE:".$this->rrule);
    }

    public function occursOn(CarbonImmutable $date): bool
    {
        return $this->recurrence()->occursAt($date->format('Y-m-d'));
    }

    public function nextOccurrenceAfter(CarbonImmutable $date): ?CarbonImmutable
    {
        $next = $this->recurrence()->getOccurrencesAfter($date->format('Y-m-d'), false, 1);

        return $next ? CarbonImmutable::parse($next[0]->format('Y-m-d'), 'UTC') : null;
    }
}
