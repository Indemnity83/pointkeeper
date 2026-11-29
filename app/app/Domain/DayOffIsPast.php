<?php

namespace App\Domain;

use App\Models\DayOff;
use DomainException;

/** A Day Off with no dates left after today can't be removed; nothing was changed. */
class DayOffIsPast extends DomainException
{
    public static function for(DayOff $dayOff): self
    {
        return new self("Day Off {$dayOff->id} has no dates left after today: past Days Off are read-only.");
    }
}
