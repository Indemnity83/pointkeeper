<?php

namespace App\Domain;

use Carbon\CarbonImmutable;

/**
 * A household date runs from one Rollover to the next in the household timezone.
 * Household dates are floating: a CarbonImmutable at 00:00 UTC that names a day,
 * not an instant.
 */
class HouseholdClock
{
    public function __construct(
        public readonly string $timezone,
        public readonly string $rolloverTime,
    ) {}

    /** The household date it is right now. */
    public function today(): CarbonImmutable
    {
        return $this->dateFor(CarbonImmutable::now());
    }

    /** The household date that the given instant falls on. */
    public function dateFor(CarbonImmutable $instant): CarbonImmutable
    {
        $local = $instant->setTimezone($this->timezone);
        $date = self::date($local->format('Y-m-d'));

        return $instant->lt($this->rolloverInstant($date)) ? $date->subDay() : $date;
    }

    /** The instant (UTC) at which the given household date begins: its opening Rollover. */
    public function rolloverInstant(CarbonImmutable $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date->format('Y-m-d').' '.$this->rolloverTime, $this->timezone)->utc();
    }

    /** A floating household date from its Y-m-d form. */
    public static function date(string $ymd): CarbonImmutable
    {
        return CarbonImmutable::parse($ymd, 'UTC')->startOfDay();
    }
}
