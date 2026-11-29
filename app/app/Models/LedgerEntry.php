<?php

namespace App\Models;

use App\Enums\LedgerReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One signed Points change. Append-only: an entry is never updated or
 * deleted, and anything that changes a balance is a new entry. Post
 * entries through App\Domain\Ledger.
 */
#[Fillable(['kid_id', 'points', 'reason', 'task_id', 'bounty_id', 'parent_id', 'note', 'household_date'])]
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'reason' => LedgerReason::class,
            'household_date' => 'immutable_date',
        ];
    }

    /** What the entry is for, by name: its Task's chore or its Bounty. */
    public function subject(): ?string
    {
        return $this->task?->chore?->name ?? $this->bounty?->name;
    }

    /**
     * Adds each entry's `running_balance`: the Kid's balance just after it
     * was posted, counting entries in the order they were posted (by id).
     *
     * @param  Builder<LedgerEntry>  $query
     */
    #[Scope]
    protected function withRunningBalance(Builder $query): void
    {
        $query->select('ledger_entries.*')->addSelect([
            'running_balance' => static::query()
                ->from('ledger_entries', 'earlier')
                ->selectRaw('sum(earlier.points)')
                ->whereColumn('earlier.kid_id', 'ledger_entries.kid_id')
                ->whereColumn('earlier.id', '<=', 'ledger_entries.id'),
        ]);
    }

    /** @return BelongsTo<Kid, $this> */
    public function kid(): BelongsTo
    {
        return $this->belongsTo(Kid::class);
    }

    /**
     * The Task the entry is for, if any.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * The Bounty the entry is for, if any.
     *
     * @return BelongsTo<Bounty, $this>
     */
    public function bounty(): BelongsTo
    {
        return $this->belongsTo(Bounty::class);
    }

    /**
     * The Parent who posted the entry; null for the listener's own work.
     *
     * @return BelongsTo<HouseholdParent, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(HouseholdParent::class, 'parent_id');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Ledger Entries are append-only.'));
        static::deleting(fn () => throw new LogicException('Ledger Entries are append-only.'));
    }
}
