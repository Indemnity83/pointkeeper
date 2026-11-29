<?php

namespace App\Mqtt;

use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\Exceptions\MqttClientException;
use PhpMqtt\Client\MqttClient;

/**
 * Publishes over the listener's open connection. A publish that fails because
 * the broker just dropped is logged and dropped: the listener republishes
 * everything once it reconnects.
 */
class ClientGateway implements MqttGateway
{
    public function __construct(private MqttClient $client) {}

    public function publish(string $topic, string $payload, bool $retain = false): void
    {
        try {
            $this->client->publish($topic, $payload, MqttClient::QOS_AT_LEAST_ONCE, $retain);
        } catch (MqttClientException $e) {
            Log::warning("MQTT publish to {$topic} failed: {$e->getMessage()}");
        }
    }
}
