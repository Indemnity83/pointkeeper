<?php

namespace App\Mqtt;

use App\Models\Kid;

/** Publishes nothing: the Republisher until state publishing lands (ticket 13). */
class NullRepublisher implements Republisher
{
    public function republish(Kid ...$kids): void {}
}
