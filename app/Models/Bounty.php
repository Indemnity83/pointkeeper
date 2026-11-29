<?php

namespace App\Models;

use App\Enums\BountyStatus;
use App\Support\DayLabel;
use App\Support\MetaLine;
use Carbon\CarbonImmutable;
use Database\Factories\BountyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A one-off extra job, not tied to any Kid: the first Kid to complete it gets
 * the Points. Change its status through App\Domain\Bounties.
 *
 * @property ?CarbonImmutable $expires_on the last household date it can be completed
 * @property ?CarbonImmutable $taken_at
 */
#[Fillable(['name', 'points', 'expires_on', 'status', 'taken_by', 'taken_at', 'created_by'])]
class Bounty extends Model
{
    /** @use HasFactory<BountyFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'points' => 'integer',
            'expires_on' => 'immutable_date',
            'status' => BountyStatus::class,
            'taken_at' => 'immutable_datetime',
        ];
    }

    /**
     * Its line of facts in a list, by status: when an open one expires, who
     * took it and when, when an expired one ran out, or when a cancelled one
     * was posted. Times are shown in the household timezone.
     */
    public function meta(string $timezone): string
    {
        return match ($this->status) {
            BountyStatus::Open => $this->expires_on
                ? __('Expires after :date', ['date' => DayLabel::for($this->expires_on)])
                : __('No expiry'),
            BountyStatus::Taken => MetaLine::join([$this->takenBy?->name, $this->taken_at?->setTimezone($timezone)->format('M j, g:ia')]),
            BountyStatus::Expired => __('Expired after :date', ['date' => $this->expires_on ? DayLabel::for($this->expires_on) : '']),
            BountyStatus::Cancelled => __('Posted :date', ['date' => $this->created_at->setTimezone($timezone)->format('M j')]),
        };
    }

    /**
     * The Kid who completed it, while it is taken.
     *
     * @return BelongsTo<Kid, $this>
     */
    public function takenBy(): BelongsTo
    {
        return $this->belongsTo(Kid::class, 'taken_by');
    }

    /** @return BelongsTo<HouseholdParent, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(HouseholdParent::class, 'created_by');
    }

    /** @return HasMany<LedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(LedgerEntry::class);
    }
}
