<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Placeholder for the listener service until the MQTT listener lands
 * (ticket 12). It only keeps the heartbeat fresh so the container's
 * healthcheck has something to read.
 */
class MqttListen extends Command
{
    protected $signature = 'mqtt:listen';

    protected $description = 'Subscribe to Pointkeeper MQTT commands and run the Rollover tick (stub)';

    public function handle(): never
    {
        while (true) {
            touch(storage_path('framework/listener.heartbeat'));
            sleep(30);
        }
    }
}
