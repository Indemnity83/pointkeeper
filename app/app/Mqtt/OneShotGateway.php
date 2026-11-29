<?php

namespace App\Mqtt;

use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\MqttClient;
use Throwable;

/**
 * Publishes from the web process: connects on first publish, flushes and
 * disconnects at the end of the request. A failure is logged and the database
 * change stands; the listener republishes everything on its next connect.
 */
class OneShotGateway implements MqttGateway
{
    private ?MqttClient $client = null;

    /** Set once a connect fails, so an unreachable broker costs the request one timeout, not one per topic. */
    private bool $unreachable = false;

    public function __construct(private ClientFactory $factory) {}

    public function publish(string $topic, string $payload, bool $retain = false): void
    {
        if ($this->unreachable) {
            return;
        }

        try {
            $this->client ??= $this->connect();
            $this->client->publish($topic, $payload, MqttClient::QOS_AT_LEAST_ONCE, $retain);
        } catch (Throwable $e) {
            Log::warning("MQTT publish to {$topic} from web failed: {$e->getMessage()}");
        }
    }

    private function connect(): MqttClient
    {
        try {
            return $this->factory->oneShot();
        } catch (Throwable $e) {
            $this->unreachable = true;

            throw $e;
        }
    }

    public function __destruct()
    {
        try {
            if ($this->client?->isConnected()) {
                $this->client->loop(true, exitWhenQueuesEmpty: true, queueWaitLimit: 2);
                $this->client->disconnect();
            }
        } catch (Throwable $e) {
            Log::warning("MQTT flush from web failed: {$e->getMessage()}");
        }
    }
}
