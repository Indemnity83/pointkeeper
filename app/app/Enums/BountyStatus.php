<?php

namespace App\Enums;

enum BountyStatus: string
{
    case Open = 'open';
    case Taken = 'taken';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Taken => 'Taken',
            self::Expired => 'Expired',
            self::Cancelled => 'Cancelled',
        };
    }
}
