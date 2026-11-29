<?php

namespace App\Domain;

use App\Enums\LedgerReason;
use App\Models\HouseholdParent;
use App\Models\HouseholdSettings;
use App\Models\Kid;
use App\Models\LedgerEntry;

/**
 * A parent handing a kid cash (spec, "Cash-out"): whole dollars, priced in
 * Points at the Conversion Rate and posted as a negative `cash_out` entry.
 * Refused under the Cash-out minimum (and never for less than $1) or
 * beyond the kid's balance.
 */
class CashOuts
{
    public function __construct(private Ledger $ledger) {}

    /** What these dollars cost in Points at the household's Conversion Rate. */
    public function points(int $dollars): int
    {
        return $dollars * HouseholdSettings::current()->conversion_rate;
    }

    /** The fewest dollars a Cash-out may be. */
    public function minimum(): int
    {
        return max(HouseholdSettings::current()->cash_out_minimum, 1);
    }

    /** @throws CashOutRefused */
    public function record(Kid $kid, int $dollars, HouseholdParent $parent): LedgerEntry
    {
        if ($dollars < $this->minimum()) {
            throw CashOutRefused::belowMinimum($this->minimum());
        }

        $balance = (int) $kid->ledgerEntries()->sum('points');

        if ($this->points($dollars) > $balance) {
            throw CashOutRefused::beyondBalance($balance);
        }

        return $this->ledger->post($kid, LedgerReason::CashOut, -$this->points($dollars), parent: $parent);
    }
}
