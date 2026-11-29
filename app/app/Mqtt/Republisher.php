<?php

namespace App\Mqtt;

use App\Models\Kid;

/**
 * Republishes the state and attributes of the Kids a change touched, and the
 * household's, so the Board catches up. The Parent Admin calls this after a
 * change; until state publishing lands (ticket 13), it is bound to
 * NullRepublisher, which publishes nothing.
 */
interface Republisher
{
    public function republish(Kid ...$kids): void;
}
