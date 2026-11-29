<?php

namespace App\Mqtt;

/** Default when no broker is configured, and used by tests. Keeps the last payload per topic. */
class RecordingGateway implements MqttGateway
{
    public array $published = [];

    public function publish(string $topic, string $payload, bool $retain = false): void
    {
        $this->published[$topic] = $payload;
    }

    public function json(string $topic): ?array
    {
        return isset($this->published[$topic]) ? json_decode($this->published[$topic], true) : null;
    }
}
