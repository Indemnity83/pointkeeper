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

    public function __construct(private ClientFactory $factory) {}

    public function publish(string $topic, string $payload, bool $retain = false): void
    {
        try {
            $this->client ??= $this->factory->oneShot();
            $this->client->publish($topic, $payload, MqttClient::QOS_AT_LEAST_ONCE, $retain);
        } catch (Throwable $e) {
            Log::warning("MQTT publish to {$topic} from web failed: {$e->getMessage()}");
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
