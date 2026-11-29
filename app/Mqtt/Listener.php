<?php

namespace App\Mqtt;

use App\Domain\RolloverResult;
use App\Domain\RolloverRunner;
use App\Models\Heartbeat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Exceptions\MqttClientException;
use PhpMqtt\Client\MqttClient;
use Throwable;

/**
 * The listener process: holds the MQTT session and ticks the Rollover. When
 * the broker drops it reconnects with capped exponential backoff and keeps
 * ticking meanwhile, so Rollover never waits on the broker. It stops on
 * stop() (SIGTERM) or when its memory passes the limit, saying `offline`.
 */
class Listener
{
    private ?MqttClient $client = null;

    private bool $stopping = false;

    private float $lastTickAt = 0.0;

    public function __construct(
        private ClientFactory $factory,
        private MessageDispatcher $dispatcher,
    ) {}

    public function run(): void
    {
        DB::disableQueryLog();
        $this->markDisconnected(); // a killed predecessor may have left it behind

        $this->tickIfDue(); // catch up before taking any command

        $backoff = new Backoff(max: config('mqtt.listener.reconnect_max_seconds'));
        $attempt = 0;

        while (! $this->stopping) {
            try {
                $this->connect();
                $attempt = 0;
                $this->client->loop(true);
            } catch (MqttClientException $e) {
                $this->client = null;
                $this->markDisconnected();

                if ($this->stopping) {
                    break;
                }

                $delay = $backoff->delay(++$attempt);
                Log::warning("MQTT connection lost ({$e->getMessage()}); retrying in {$delay}s");
                $this->idle($delay);
            }
        }

        $this->sayOffline();
        $this->markDisconnected();
    }

    /** Asks the loop to finish; safe to call from a signal handler. */
    public function stop(): void
    {
        $this->stopping = true;
        $this->client?->interrupt();
    }

    /**
     * One tick: beat the heartbeat (the healthcheck file and the record the
     * Rollover reads to spot downtime), refresh the connected marker if the
     * broker connection is up, catch up Rollover and, if it processed a date,
     * republish everything: a new household date changes the date, Day Offs
     * and Rotations of every sensor, whether or not any Kid's Tasks changed.
     * It ticks while disconnected too; only the marker goes stale.
     */
    public function tick(): RolloverResult
    {
        touch(config('mqtt.listener.heartbeat_file'));
        Heartbeat::beat();

        if ($this->client?->isConnected()) {
            $this->markConnected();
        }

        $result = app(RolloverRunner::class)->catchUp();

        if (! $result->isEmpty()) {
            app(StatePublisher::class)->publishAll();
        }

        return $result;
    }

    private function connect(): void
    {
        $this->client = $this->factory->listener();
        $this->bindGateway(new ClientGateway($this->client));
        Log::info('MQTT connected to '.config('mqtt.host').':'.config('mqtt.port'));
        $this->markConnected();

        $this->client->publish(Topics::STATUS, 'online', MqttClient::QOS_AT_LEAST_ONCE, retain: true);

        // Dispatch from the received-message handler, not per-subscription
        // callbacks: php-mqtt only activates a callback on SUBACK, and the broker
        // delivers the session's queued commands right after CONNACK, before it.
        $this->client->registerMessageReceivedEventHandler(
            fn (MqttClient $client, string $topic, string $message) => $this->dispatcher->dispatch($topic, $message),
        );
        foreach ([Topics::TASK_COMMANDS, Topics::BOUNTY_COMMANDS, Topics::HA_STATUS] as $filter) {
            $this->client->subscribe($filter, null, MqttClient::QOS_AT_LEAST_ONCE);
        }

        app(StatePublisher::class)->publishAll();

        $this->client->registerLoopEventHandler(fn () => $this->tickIfDue());
    }

    /** Ticks while there's no connection to loop on, until the delay is up or we're stopped. */
    private function idle(int $seconds): void
    {
        $until = microtime(true) + $seconds;

        while (! $this->stopping && microtime(true) < $until) {
            $this->tickIfDue();
            usleep(100_000);
        }
    }

    private function tickIfDue(): void
    {
        if (microtime(true) - $this->lastTickAt < config('mqtt.listener.tick_seconds')) {
            return;
        }

        $this->lastTickAt = microtime(true);
        $this->tick();

        $megabytes = memory_get_usage(true) / 1024 / 1024;
        if ($megabytes > config('mqtt.listener.memory_limit_mb')) {
            Log::warning(sprintf('Listener memory at %.1f MB is over the limit; exiting for a restart', $megabytes));
            $this->stop();
        }
    }

    /** LWT fires only on an ungraceful disconnect, so a clean exit says `offline` itself. */
    private function sayOffline(): void
    {
        try {
            if ($this->client?->isConnected()) {
                $this->client->publish(Topics::STATUS, 'offline', MqttClient::QOS_AT_LEAST_ONCE, retain: true);
                $this->client->disconnect();
            }
        } catch (Throwable $e) {
            Log::warning("MQTT offline on shutdown failed: {$e->getMessage()}");
        }
    }

    /** The healthcheck needs this file fresh as well as the heartbeat: the tick alone runs while disconnected. */
    private function markConnected(): void
    {
        touch(config('mqtt.listener.connected_file'));
    }

    private function markDisconnected(): void
    {
        @unlink(config('mqtt.listener.connected_file'));
    }

    private function bindGateway(MqttGateway $gateway): void
    {
        app()->instance(MqttGateway::class, $gateway);
    }
}
