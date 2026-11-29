<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One Kid's instance of a Chore on a household date. Points and Missed Penalty
 * are snapshots taken at generation: never read them back through the Chore.
 *
 * @property CarbonImmutable $household_date
 * @property CarbonImmutable $due_at
 */
#[Fillable([
    'chore_id', 'kid_id', 'household_date', 'points', 'missed_penalty',
    'status', 'due_at', 'completed_at', 'missed_at',
])]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'household_date' => 'immutable_date',
            'points' => 'integer',
            'missed_penalty' => 'integer',
            'status' => TaskStatus::class,
            'due_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'missed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Chore, $this> */
    public function chore(): BelongsTo
    {
        return $this->belongsTo(Chore::class);
    }

    /** @return BelongsTo<Kid, $this> */
    public function kid(): BelongsTo
    {
        return $this->belongsTo(Kid::class);
    }

    /** @return HasMany<LedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
