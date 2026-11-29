<?php

namespace App\Models;

use App\Enums\TaskStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
    'penalty_waived', 'status', 'due_at', 'completed_at', 'missed_at',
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
            'penalty_waived' => 'boolean',
            'status' => TaskStatus::class,
            'due_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'missed_at' => 'immutable_datetime',
        ];
    }

    /**
     * What the Task totals on the Ledger as Missed: minus its Missed Penalty,
     * or nothing when downtime waived the penalty.
     */
    public function missedTotal(): int
    {
        return $this->penalty_waived ? 0 : -$this->missed_penalty;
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

    /**
     * The outcomes a Correction can set the Task to: Completed or Missed,
     * whichever it isn't.
     *
     * @return list<TaskStatus>
     */
    public function correctionOutcomes(): array
    {
        return array_values(array_filter(
            [TaskStatus::Completed, TaskStatus::Missed],
            fn (TaskStatus $outcome) => $outcome !== $this->status,
        ));
    }

    /**
     * Whether the Task is carried on the household date: from an earlier date
     * and still open (only an `until_next` Task outlives its own date).
     */
    public function isCarriedOn(CarbonImmutable $date): bool
    {
        return $this->status === TaskStatus::Open && $this->household_date->lt($date);
    }

    /**
     * The Tasks a household date shows: its own, plus earlier ones still open
     * (carried), as the Board lists them. A Cancelled Task never shows.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function showingOn(Builder $query, CarbonImmutable $date): void
    {
        $query->where(fn (Builder $query) => $query
            ->where(fn (Builder $query) => $query->notCancelled()->whereDate('household_date', $date))
            ->orWhere(fn (Builder $query) => $query
                ->whereDate('household_date', '<', $date)
                ->where('status', TaskStatus::Open)));
    }

    /**
     * The Tasks of the household dates from `$from` up to, not including,
     * `$until`, leaving out Cancelled ones.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function between(Builder $query, CarbonImmutable $from, CarbonImmutable $until): void
    {
        $query->notCancelled()->whereDate('household_date', '>=', $from)->whereDate('household_date', '<', $until);
    }

    /**
     * Every Task but the Cancelled: the ones that count.
     *
     * @param  Builder<Task>  $query
     */
    #[Scope]
    protected function notCancelled(Builder $query): void
    {
        $query->where('status', '!=', TaskStatus::Cancelled);
    }
}
