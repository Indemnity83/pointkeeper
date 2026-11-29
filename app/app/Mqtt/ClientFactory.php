<?php

namespace App\Mqtt;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

/** Connects MQTT clients to the broker in config/mqtt.php. */
class ClientFactory
{
    /**
     * The listener's connection: a fixed client id with a persistent session
     * (clean_session=false), so QoS 1 commands published while it was down
     * are delivered when it comes back, and `offline` (retained) as its LWT.
     */
    public function listener(): MqttClient
    {
        $settings = $this->settings()
            ->setLastWillTopic(Topics::STATUS)
            ->setLastWillMessage('offline')
            ->setRetainLastWill(true)
            ->setLastWillQualityOfService(MqttClient::QOS_AT_LEAST_ONCE);

        return $this->connect(config('mqtt.listener.client_id'), $settings, cleanSession: false);
    }

    /** A short-lived connection for the web process, which can't hold one open. */
    public function oneShot(): MqttClient
    {
        return $this->connect('pointkeeper-web-'.bin2hex(random_bytes(3)), $this->settings(), cleanSession: true);
    }

    /** Blank credentials (compose passes unset ones as "") mean anonymous. */
    private function settings(): ConnectionSettings
    {
        return (new ConnectionSettings)
            ->setUsername(filled(config('mqtt.username')) ? config('mqtt.username') : null)
            ->setPassword(filled(config('mqtt.password')) ? config('mqtt.password') : null)
            ->setKeepAliveInterval(30)
            ->setConnectTimeout(5)
            ->setSocketTimeout(5);
    }

    private function connect(string $clientId, ConnectionSettings $settings, bool $cleanSession): MqttClient
    {
        $client = new MqttClient((string) config('mqtt.host'), config('mqtt.port'), $clientId, MqttClient::MQTT_3_1_1);
        $client->connect($settings, $cleanSession);

        return $client;
    }
}
