<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * A household date as the Parent Admin shows it ("Sat, Nov 28"). Given
 * today's household date, a date in another year carries its year too.
 */
final class DayLabel
{
    public static function for(CarbonImmutable $date, ?CarbonImmutable $today = null): string
    {
        return $date->format($today !== null && $date->year !== $today->year ? 'D, M j, Y' : 'D, M j');
    }
}
