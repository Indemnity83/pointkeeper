<?php

namespace App\Models;

use App\Domain\HouseholdClock;
use DateTimeZone;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The one household's settings, kept in a single row.
 *
 * @property string $timezone
 * @property string $rollover_time HH:MM in the household timezone
 * @property int $conversion_rate Points per dollar
 * @property int $cash_out_minimum dollars
 * @property int $perfect_day_bonus Points
 */
#[Fillable(['timezone', 'rollover_time', 'conversion_rate', 'cash_out_minimum', 'perfect_day_bonus'])]
class HouseholdSettings extends Model
{
    /** The household's settings, created with their defaults the first time they're asked for. */
    public static function current(): self
    {
        return static::firstOrCreate(['id' => 1], static::defaults());
    }

    /** @return array<string, string|int> */
    public static function defaults(): array
    {
        return [
            'timezone' => static::containerTimezone(),
            'rollover_time' => '03:00',
            'conversion_rate' => 10,
            'cash_out_minimum' => 1,
            'perfect_day_bonus' => 5,
        ];
    }

    /**
     * The Rollover time can't be earlier than 03:00: an earlier time can fall in a
     * DST gap (02:00–03:00 doesn't exist on the morning DST starts).
     *
     * @return array<string, array<int, string>>
     */
    public static function rules(): array
    {
        return [
            'timezone' => ['required', 'timezone:all_with_bc'],
            'rollover_time' => ['required', 'date_format:H:i', 'after_or_equal:03:00'],
            'conversion_rate' => ['required', 'integer', 'min:1'],
            'cash_out_minimum' => ['required', 'integer', 'min:0'],
            'perfect_day_bonus' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * The timezone the container runs with (its TZ), as a first guess at the household's.
     * It seeds the stored setting once; after that only the Settings screen changes it.
     */
    private static function containerTimezone(): string
    {
        $tz = getenv('TZ');

        return is_string($tz) && in_array($tz, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true) ? $tz : 'UTC';
    }

    public function clock(): HouseholdClock
    {
        return new HouseholdClock($this->timezone, $this->rollover_time);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'conversion_rate' => 'integer',
            'cash_out_minimum' => 'integer',
            'perfect_day_bonus' => 'integer',
        ];
    }
}
