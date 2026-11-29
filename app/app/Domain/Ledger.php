<?php

namespace App\Domain;

use App\Enums\LedgerReason;
use App\Models\HouseholdParent;
use App\Models\Kid;
use App\Models\LedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Factory as Auth;

/**
 * The one place Ledger Entries are written. The acting parent is whoever is
 * signed in to the Parent Admin; work done by the listener (a kid's tap,
 * Rollover, Perfect Day) has no parent and records null. A caller that knows
 * the acting parent (a Correction) passes them explicitly. A Perfect Day
 * entry carries the household date it was judged for.
 */
class Ledger
{
    public function __construct(private Auth $auth) {}

    public function post(
        Kid $kid,
        LedgerReason $reason,
        int $points,
        ?int $taskId = null,
        ?int $bountyId = null,
        ?string $note = null,
        ?HouseholdParent $parent = null,
        ?CarbonImmutable $householdDate = null,
    ): LedgerEntry {
        return LedgerEntry::create([
            'kid_id' => $kid->id,
            'points' => $points,
            'reason' => $reason,
            'task_id' => $taskId,
            'bounty_id' => $bountyId,
            'parent_id' => $parent->id ?? $this->auth->guard()->id(),
            'note' => $note,
            'household_date' => $householdDate,
        ]);
    }
}
