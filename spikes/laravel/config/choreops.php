<?php

return [
    // Household timezone. A household date runs from Rollover to Rollover in this zone.
    'timezone' => env('CHOREOPS_TZ', env('TZ', 'America/Los_Angeles')),
    'rollover_time' => env('CHOREOPS_ROLLOVER_TIME', '03:00'),

    // How often the mqtt:listen loop checks whether a Rollover is due (seconds).
    'tick_seconds' => (int) env('CHOREOPS_TICK_SECONDS', 30),
    'heartbeat_file' => env('CHOREOPS_HEARTBEAT_FILE', storage_path('framework/listener.heartbeat')),

    'mqtt' => [
        'host' => env('MQTT_HOST', '127.0.0.1'),
        'port' => (int) env('MQTT_PORT', 1883),
        'username' => env('MQTT_USERNAME'),
        'password' => env('MQTT_PASSWORD'),
        'base_topic' => env('MQTT_BASE_TOPIC', 'choreops'),
        'discovery_prefix' => env('MQTT_DISCOVERY_PREFIX', 'homeassistant'),
    ],
];
