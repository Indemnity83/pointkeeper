<?php

namespace App\Console\Commands;

use App\Domain\RolloverRunner;
use App\Models\Heartbeat;
use Illuminate\Console\Command;

/**
 * Placeholder for the listener service until the MQTT listener lands
 * (ticket 12). Each tick it beats the heartbeat (the file the container's
 * healthcheck reads, and the record the Rollover reads to spot downtime),
 * then runs Rollover catch-up.
 */
class MqttListen extends Command
{
    protected $signature = 'mqtt:listen';

    protected $description = 'Subscribe to Pointkeeper MQTT commands and run the Rollover tick (stub)';

    public function handle(): never
    {
        while (true) {
            $this->tick();
            sleep(30);
        }
    }

    public function tick(): void
    {
        touch(storage_path('framework/listener.heartbeat'));
        Heartbeat::beat();
        app(RolloverRunner::class)->catchUp();
    }
}
