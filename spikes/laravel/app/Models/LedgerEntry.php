<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only: never updated or deleted by the app. */
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public function kid(): BelongsTo
    {
        return $this->belongsTo(Kid::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Ledger Entries are append-only.'));
        static::deleting(fn () => throw new \LogicException('Ledger Entries are append-only.'));
    }
}
