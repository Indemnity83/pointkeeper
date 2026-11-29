<?php

namespace App\Mqtt;

use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\MqttClient;

class ClientFactory
{
    public static function make(string $clientId, bool $withWill = false): MqttClient
    {
        $cfg = config('choreops.mqtt');
        $settings = (new ConnectionSettings)
            ->setUsername($cfg['username'])
            ->setPassword($cfg['password'])
            ->setKeepAliveInterval(30)
            ->setConnectTimeout(5);
        if ($withWill) {
            $settings = $settings
                ->setLastWillTopic($cfg['base_topic'].'/status')
                ->setLastWillMessage('offline')
                ->setRetainLastWill(true)
                ->setLastWillQualityOfService(MqttClient::QOS_AT_LEAST_ONCE);
        }
        $client = new MqttClient($cfg['host'], $cfg['port'], $clientId, MqttClient::MQTT_3_1_1);
        $client->connect($settings, true);

        return $client;
    }
}
