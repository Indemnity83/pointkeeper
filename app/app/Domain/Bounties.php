<?php

namespace App\Domain;

use App\Enums\BountyStatus;
use App\Enums\LedgerReason;
use App\Models\Bounty;
use App\Models\Kid;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Every change to a Bounty's status. Each change is a conditional update on
 * the status it expects, so when two Kids complete the same Bounty at once,
 * exactly one wins. A refused change returns false, for the caller to log.
 */
class Bounties
{
    public function __construct(private Ledger $ledger) {}

    /** Gives an open Bounty to the Kid and posts its Points. */
    public function complete(Bounty $bounty, Kid $kid): bool
    {
        return DB::transaction(function () use ($bounty, $kid) {
            $claimed = $this->transition($bounty, ['status' => BountyStatus::Open], [
                'status' => BountyStatus::Taken,
                'taken_by' => $kid->id,
                'taken_at' => CarbonImmutable::now(),
            ]);

            if ($claimed) {
                $this->ledger->post($kid, LedgerReason::Bounty, $bounty->points, bountyId: $bounty->id);
            }

            return $claimed;
        });
    }

    /** A parent withdraws an open Bounty. */
    public function cancel(Bounty $bounty): bool
    {
        return $this->transition($bounty, ['status' => BountyStatus::Open], ['status' => BountyStatus::Cancelled]);
    }

    /**
     * Expires every open Bounty whose expiry date is before the given
     * household date. No penalty: an expired Bounty just goes away.
     */
    public function expireBefore(CarbonImmutable $date): int
    {
        return Bounty::query()
            ->where('status', BountyStatus::Open)
            ->whereNotNull('expires_on')
            ->whereDate('expires_on', '<', $date)
            ->update(['status' => BountyStatus::Expired]);
    }

    /**
     * A parent takes a taken Bounty back from its Kid and reopens it. The
     * compensating Correction cancels whatever the Ledger holds for the
     * Bounty for that Kid.
     */
    public function reverse(Bounty $bounty): bool
    {
        return DB::transaction(function () use ($bounty) {
            $kid = $bounty->takenBy;

            $reopened = $this->transition($bounty, ['status' => BountyStatus::Taken, 'taken_by' => $kid?->id], [
                'status' => BountyStatus::Open,
                'taken_by' => null,
                'taken_at' => null,
            ]);

            if (! $reopened) {
                return false;
            }

            $held = (int) $bounty->ledgerEntries()->whereBelongsTo($kid)->sum('points');

            if ($held !== 0) {
                $this->ledger->post($kid, LedgerReason::Correction, -$held, bountyId: $bounty->id);
            }

            return true;
        });
    }

    /**
     * Updates the Bounty only if it still is as expected (a stale model
     * changes nothing), then refreshes the model. Returns whether it changed.
     *
     * @param  array<string, mixed>  $expected
     * @param  array<string, mixed>  $attributes
     */
    private function transition(Bounty $bounty, array $expected, array $attributes): bool
    {
        $changed = Bounty::query()
            ->whereKey($bounty->id)
            ->where($expected)
            ->update($attributes) === 1;

        $bounty->refresh();

        return $changed;
    }
}
