<?php

namespace App\Console\Commands;

use App\Mqtt\Listener;
use Illuminate\Console\Command;

/**
 * The listener service: holds the MQTT session, ticks the Rollover and beats
 * the heartbeat the container's healthcheck reads. Exits only on SIGTERM or
 * SIGINT, or when over its memory limit (Docker restarts it).
 */
class MqttListen extends Command
{
    protected $signature = 'mqtt:listen';

    protected $description = 'Hold the Pointkeeper MQTT session and run the Rollover tick';

    public function handle(Listener $listener): int
    {
        pcntl_async_signals(true);
        foreach ([SIGTERM, SIGINT] as $signal) {
            pcntl_signal($signal, fn () => $listener->stop());
        }

        $listener->run();

        return self::SUCCESS;
    }
}
