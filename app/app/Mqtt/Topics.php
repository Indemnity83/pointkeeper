<?php

namespace App\Mqtt;

/** The topics of the MQTT contract (spec). Renaming one breaks Home Assistant's entities. */
final class Topics
{
    /** Availability: `online` / `offline`, retained; `offline` is also the LWT. */
    public const STATUS = 'pointkeeper/status';

    /** `pointkeeper/task/<task_id>/complete|uncomplete` from the card. */
    public const TASK_COMMANDS = 'pointkeeper/task/+/+';

    /** `pointkeeper/bounty/<bounty_id>/complete` from the card. */
    public const BOUNTY_COMMANDS = 'pointkeeper/bounty/+/complete';

    /** Home Assistant's birth message (`online`) and will. */
    public const HA_STATUS = 'homeassistant/status';

    /** Household sensor state: the count of open Tasks across kids. */
    public const HOUSEHOLD_STATE = 'pointkeeper/household/state';

    /** Household sensor attributes (JSON). */
    public const HOUSEHOLD_ATTRIBUTES = 'pointkeeper/household/attributes';

    /** A sensor's Home Assistant discovery config, retained; an empty payload removes the entity. */
    public static function sensorConfig(string $uniqueId): string
    {
        return "homeassistant/sensor/{$uniqueId}/config";
    }

    /** Kid sensor state: the Points balance. */
    public static function kidState(string $slug): string
    {
        return "pointkeeper/kid/{$slug}/state";
    }

    /** Kid sensor attributes (JSON). */
    public static function kidAttributes(string $slug): string
    {
        return "pointkeeper/kid/{$slug}/attributes";
    }
}
