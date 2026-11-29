<?php

namespace App\Models;

use App\Enums\LedgerReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One signed Points change. Append-only: an entry is never updated or
 * deleted, and anything that changes a balance is a new entry. Post
 * entries through App\Domain\Ledger.
 */
#[Fillable(['kid_id', 'points', 'reason', 'task_id', 'bounty_id', 'parent_id', 'note'])]
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'reason' => LedgerReason::class,
        ];
    }

    /** @return BelongsTo<Kid, $this> */
    public function kid(): BelongsTo
    {
        return $this->belongsTo(Kid::class);
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Ledger Entries are append-only.'));
        static::deleting(fn () => throw new LogicException('Ledger Entries are append-only.'));
    }
}
