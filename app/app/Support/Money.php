<?php

namespace App\Support;

/**
 * Formats money, which is always integer cents, for display: the one place
 * the "$" and the two decimals live. Pointkeeper tracks Points, not cash;
 * money shows only where Points meet dollars (a Cash-out).
 */
final class Money
{
    public static function format(int $cents): string
    {
        $formatted = '$'.number_format(abs($cents) / 100, 2);

        return $cents < 0 ? '−'.$formatted : $formatted;
    }
}
