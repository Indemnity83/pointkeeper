<?php

namespace App\Console\Commands;

use App\Domain\KidPublisher;
use App\Domain\RolloverRunner;
use App\Domain\TaskOutcomes;
use App\Models\Task;
use App\Mqtt\ClientFactory;
use App\Mqtt\ClientGateway;
use App\Mqtt\MqttGateway;
use Illuminate\Console\Command;
use PhpMqtt\Client\MqttClient;

/**
 * The one long-running non-web process: MQTT subscriber AND Rollover clock tick.
 * Collapses "mqtt:listen + schedule:work" into a single loop.
 */
class MqttListen extends Command
{
    protected $signature = 'mqtt:listen';

    protected $description = 'Subscribe to ChoreOps MQTT commands, publish HA discovery/state, and run Rollover ticks';

    public function handle(): int
    {
        $base = config('choreops.mqtt.base_topic');
        $client = ClientFactory::make('choreops-listener', withWill: true);
        app()->instance(MqttGateway::class, new ClientGateway($client));

        $publisher = app(KidPublisher::class);
        $rollover = app(RolloverRunner::class);
        $outcomes = app(TaskOutcomes::class);

        $caughtUp = $rollover->catchUp();
        $this->info('Catch-up processed: '.(implode(', ', $caughtUp) ?: 'nothing'));
        $publisher->publishAll();

        $client->subscribe("{$base}/task/+/+", function (string $topic) use ($outcomes) {
            if (! preg_match('#/task/(\d+)/(complete|uncomplete)$#', $topic, $m)) {
                return;
            }
            $task = Task::find($m[1]);
            if (! $task) {
                return;
            }
            $ok = $m[2] === 'complete' ? $outcomes->complete($task) : $outcomes->uncomplete($task);
            $this->line("{$m[2]} task {$task->id}: ".($ok ? 'ok' : 'ignored'));
        }, MqttClient::QOS_AT_LEAST_ONCE);

        // HA birth message: republish everything (HA may have restarted and lost non-retained state).
        $client->subscribe(config('choreops.mqtt.discovery_prefix').'/status', function ($topic, $message) use ($publisher) {
            if ($message === 'online') {
                $publisher->publishAll();
            }
        });

        $tick = config('choreops.tick_seconds');
        $lastTick = 0.0;
        $client->registerLoopEventHandler(function (MqttClient $client) use (&$lastTick, $tick, $rollover) {
            if (microtime(true) - $lastTick < $tick) {
                return;
            }
            $lastTick = microtime(true);
            if ($done = $rollover->catchUp()) {
                $this->info('Rollover: '.implode(', ', $done));
            }
            @touch(config('choreops.heartbeat_file'));
        });

        pcntl_async_signals(true);
        foreach ([SIGTERM, SIGINT] as $sig) {
            pcntl_signal($sig, fn () => $client->interrupt());
        }

        $client->loop(true);

        // Graceful exit: LWT only fires on ungraceful disconnects, so say offline ourselves.
        $client->publish("{$base}/status", 'offline', MqttClient::QOS_AT_LEAST_ONCE, true);
        $client->disconnect();

        return self::SUCCESS;
    }
}
