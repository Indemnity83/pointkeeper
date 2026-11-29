<?php

namespace App\Mqtt;

use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\MqttClient;

/**
 * For the web process (Filament Corrections): connect lazily per request, publish, disconnect.
 * PHP-FPM / classic FrankenPHP has no persistent state between requests, so this is a fresh
 * TCP+MQTT handshake per request that publishes anything.
 */
class OneShotGateway implements MqttGateway
{
    private ?MqttClient $client = null;

    public function publish(string $topic, string $payload, bool $retain = false): void
    {
        try {
            $this->client ??= ClientFactory::make('choreops-web-'.bin2hex(random_bytes(3)));
            $this->client->publish($topic, $payload, MqttClient::QOS_AT_MOST_ONCE, $retain);
        } catch (\Throwable $e) {
            // The DB change stands; the listener republishes everything on its next start/HA birth.
            Log::warning('MQTT publish from web failed: '.$e->getMessage());
        }
    }

    public function __destruct()
    {
        if ($this->client?->isConnected()) {
            $this->client->loop(true, true); // flush
            $this->client->disconnect();
        }
    }
}
