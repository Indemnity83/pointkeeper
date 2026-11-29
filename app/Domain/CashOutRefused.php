<?php

namespace App\Domain;

use DomainException;

/** A Cash-out the rules don't allow; nothing was posted. Its message is for the parent. */
class CashOutRefused extends DomainException
{
    public static function belowMinimum(int $minimum): self
    {
        return new self(__('A Cash-out is at least $:minimum.', ['minimum' => $minimum]));
    }

    public static function beyondBalance(int $balance): self
    {
        return new self(__('That’s more than a balance of :points covers.', ['points' => trans_choice(':count pt|:count pts', $balance)]));
    }
}
