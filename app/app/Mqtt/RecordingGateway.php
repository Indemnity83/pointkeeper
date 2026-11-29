<?php

namespace App\Mqtt;

/** Used by tests, and by the web process when no broker is configured. Keeps the last payload per topic. */
class RecordingGateway implements MqttGateway
{
    /** @var array<string, string> */
    public array $published = [];

    /** @var array<string, bool> */
    public array $retained = [];

    public function publish(string $topic, string $payload, bool $retain = false): void
    {
        $this->published[$topic] = $payload;
        $this->retained[$topic] = $retain;
    }

    /** @return array<string, mixed>|null */
    public function json(string $topic): ?array
    {
        return isset($this->published[$topic]) ? json_decode($this->published[$topic], true) : null;
    }
}
