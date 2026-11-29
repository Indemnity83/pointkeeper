<?php

namespace App\Domain;

use Carbon\CarbonImmutable;

/**
 * A household date runs from Rollover to Rollover in the household timezone.
 * Household dates are represented as CarbonImmutable at 00:00 UTC ("floating" dates).
 */
class HouseholdClock
{
    public function __construct(
        public readonly string $timezone,
        public readonly string $rolloverTime = '03:00',
    ) {}

    public static function fromConfig(): self
    {
        return new self(config('choreops.timezone'), config('choreops.rollover_time'));
    }

    public function now(): CarbonImmutable
    {
        return CarbonImmutable::now('UTC');
    }

    public function today(): CarbonImmutable
    {
        return $this->dateFor($this->now());
    }

    public function dateFor(CarbonImmutable $instant): CarbonImmutable
    {
        $local = $instant->setTimezone($this->timezone);
        $date = $local->format('Y-m-d');
        if ($local->lt($this->startOf(CarbonImmutable::parse($date, 'UTC')))) {
            $date = $local->subDay()->format('Y-m-d');
        }

        return CarbonImmutable::parse($date, 'UTC');
    }

    /** The instant (UTC) at which the given household date begins, i.e. its opening Rollover. */
    public function startOf(CarbonImmutable $date): CarbonImmutable
    {
        // If rollover_time falls in a DST gap, Carbon shifts it forward (e.g. 02:30 -> 03:30).
        return CarbonImmutable::parse($date->format('Y-m-d').' '.$this->rolloverTime, $this->timezone)->utc();
    }

    public function endOf(CarbonImmutable $date): CarbonImmutable
    {
        return $this->startOf($date->addDay());
    }

    public static function date(string $ymd): CarbonImmutable
    {
        return CarbonImmutable::parse($ymd, 'UTC');
    }
}
