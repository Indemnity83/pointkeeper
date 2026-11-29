<?php

namespace App\Mqtt;

/** Where Pointkeeper's state goes out to MQTT. Publishers depend on this, never on a client. */
interface MqttGateway
{
    public function publish(string $topic, string $payload, bool $retain = false): void;
}
