<?php

namespace App\Enums;

enum BountyStatus: string
{
    case Open = 'open';
    case Taken = 'taken';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
}
