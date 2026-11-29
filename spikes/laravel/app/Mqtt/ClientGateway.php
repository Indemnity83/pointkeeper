<?php

namespace App\Mqtt;

use PhpMqtt\Client\MqttClient;

/** Publishes over an already-connected client (the long-running listener's connection). */
class ClientGateway implements MqttGateway
{
    public function __construct(private MqttClient $client) {}

    public function publish(string $topic, string $payload, bool $retain = false): void
    {
        $this->client->publish($topic, $payload, MqttClient::QOS_AT_LEAST_ONCE, $retain);
    }
}
