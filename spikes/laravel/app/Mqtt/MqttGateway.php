<?php

namespace App\Mqtt;

interface MqttGateway
{
    public function publish(string $topic, string $payload, bool $retain = false): void;
}
