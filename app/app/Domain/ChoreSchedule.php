<?php

namespace App\Domain;

use App\Enums\SchedulePreset;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Arr;
use InvalidArgumentException;
use RRule\RRule;

/**
 * A Chore's schedule: an RRULE stored as a string without DTSTART (the Chore's
 * starts_on is its DTSTART), evaluated on floating household dates. This class
 * builds the presets and recognises them back from a stored rule.
 */
final class ChoreSchedule
{
    /** RRULE day codes, in calendar order (weeks start Sunday). */
    public const DAYS = ['SU', 'MO', 'TU', 'WE', 'TH', 'FR', 'SA'];

    private const WEEKDAYS = ['MO', 'TU', 'WE', 'TH', 'FR'];

    /**
     * @param  list<string>  $days  the weekly preset's days, in calendar order; empty unless weekly or weekdays
     */
    private function __construct(
        public readonly string $rrule,
        public readonly SchedulePreset $preset,
        public readonly array $days = [],
    ) {}

    public static function everyDay(): self
    {
        return new self('FREQ=DAILY', SchedulePreset::EveryDay);
    }

    public static function weekdays(): self
    {
        return new self('FREQ=WEEKLY;BYDAY='.implode(',', self::WEEKDAYS), SchedulePreset::Weekdays, self::WEEKDAYS);
    }

    /** @param  list<string>  $days  RRULE day codes (MO, TU, …) */
    public static function weeklyOn(array $days): self
    {
        $days = array_map(strtoupper(...), $days);

        if ($days === [] || array_diff($days, self::DAYS) !== []) {
            throw new InvalidArgumentException('A weekly schedule needs one or more of '.implode(', ', self::DAYS).'.');
        }

        $days = array_values(array_intersect(self::DAYS, $days));

        return new self('FREQ=WEEKLY;BYDAY='.implode(',', $days), SchedulePreset::Weekly, $days);
    }

    /** Recognises a stored RRULE as its preset, or Custom; throws if it doesn't parse. */
    public static function fromRrule(string $rrule): self
    {
        self::parse($rrule, CarbonImmutable::create(2026));

        $parts = self::parts($rrule);
        unset($parts['WKST']);
        if (($parts['INTERVAL'] ?? '1') === '1') {
            unset($parts['INTERVAL']);
        }

        $freq = $parts['FREQ'];
        $days = isset($parts['BYDAY']) ? explode(',', $parts['BYDAY']) : null;
        $other = array_diff_key($parts, ['FREQ' => true, 'BYDAY' => true]);

        if ($other !== [] || ! in_array($freq, ['DAILY', 'WEEKLY'], true)) {
            return new self($rrule, SchedulePreset::Custom);
        }

        if ($days === null) {
            return $freq === 'DAILY' ? new self($rrule, SchedulePreset::EveryDay) : new self($rrule, SchedulePreset::Custom);
        }

        if (array_diff($days, self::DAYS) !== []) {
            return new self($rrule, SchedulePreset::Custom); // e.g. 1MO
        }

        $days = array_values(array_intersect(self::DAYS, $days));
        $preset = $days === self::WEEKDAYS ? SchedulePreset::Weekdays : SchedulePreset::Weekly;

        return new self($rrule, $preset, $days);
    }

    /** The schedule as the Parent Admin says it: "Every day", "Weekdays", "Tuesdays". */
    public function inWords(): string
    {
        return match ($this->preset) {
            SchedulePreset::EveryDay => 'Every day',
            SchedulePreset::Weekdays => 'Weekdays',
            SchedulePreset::Weekly => Arr::join(array_map(self::dayName(...), $this->days), ', ', ' and '),
            SchedulePreset::Custom => ucfirst(self::parse($this->rrule, CarbonImmutable::create(2026))
                ->humanReadable(['include_start' => false, 'include_until' => false])),
        };
    }

    /**
     * The next dates the schedule falls on, from a date (or its start, if later).
     *
     * @return list<CarbonImmutable>
     */
    public function upcoming(CarbonImmutable $startsOn, CarbonImmutable $from, int $count): array
    {
        $from = $from->max($startsOn);

        return array_map(
            fn (DateTimeInterface $date) => HouseholdClock::date($date->format('Y-m-d')),
            self::parse($this->rrule, $startsOn)->getOccurrencesAfter($from->format('Y-m-d'), true, $count),
        );
    }

    private static function dayName(string $day): string
    {
        return match ($day) {
            'SU' => 'Sundays', 'MO' => 'Mondays', 'TU' => 'Tuesdays', 'WE' => 'Wednesdays',
            'TH' => 'Thursdays', 'FR' => 'Fridays', 'SA' => 'Saturdays',
        };
    }

    public static function isValid(string $rrule): bool
    {
        try {
            self::parse($rrule, CarbonImmutable::create(2026));

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /** Parses a stored RRULE from its DTSTART; throws InvalidArgumentException if it doesn't parse. */
    public static function parse(string $rrule, CarbonImmutable $startsOn): RRule
    {
        if (trim($rrule) === '' || str_contains(strtoupper($rrule), 'DTSTART') || str_contains($rrule, "\n")) {
            throw new InvalidArgumentException('A Chore\'s RRULE is a single rule without DTSTART.');
        }

        return new RRule('DTSTART:'.$startsOn->format('Ymd')."\nRRULE:".$rrule);
    }

    /** @return array<string, string> */
    private static function parts(string $rrule): array
    {
        $parts = [];
        foreach (explode(';', strtoupper(trim($rrule))) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $parts[$key] = $value;
        }

        return $parts;
    }
}
