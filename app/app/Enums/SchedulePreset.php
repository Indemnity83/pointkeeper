<?php

namespace App\Enums;

/** The schedule presets the Parent Admin offers for a Chore's RRULE. */
enum SchedulePreset: string
{
    case EveryDay = 'every_day';
    case Weekdays = 'weekdays';
    case Weekly = 'weekly';
    case Custom = 'custom';
}
