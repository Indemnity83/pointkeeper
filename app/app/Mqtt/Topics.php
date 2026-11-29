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
}
