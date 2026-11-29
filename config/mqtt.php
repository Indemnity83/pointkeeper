<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Broker
    |--------------------------------------------------------------------------
    |
    | Home Assistant's Mosquitto. With no host the web process records what it
    | would publish instead of connecting (see AppServiceProvider). The topics
    | themselves are the MQTT contract and live in App\Mqtt\Topics.
    |
    */

    'host' => env('MQTT_HOST'),
    'port' => (int) env('MQTT_PORT', 1883),
    'username' => env('MQTT_USERNAME'),
    'password' => env('MQTT_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Listener
    |--------------------------------------------------------------------------
    |
    | The mqtt:listen process. Its client id is fixed so its persistent session
    | (clean_session=false) survives restarts. The heartbeat file (touched every
    | tick) and the connected file (touched only while connected to the broker)
    | are what the listener's Docker healthcheck reads; keep them in step with
    | compose. The image puts the connected file on /data, the volume `web`
    | shares, so Settings can show whether the listener is connected.
    |
    */

    'listener' => [
        'client_id' => env('MQTT_CLIENT_ID', 'pointkeeper-listener'),
        'tick_seconds' => (int) env('POINTKEEPER_TICK_SECONDS', 30),
        'heartbeat_file' => env('POINTKEEPER_HEARTBEAT_FILE', storage_path('framework/listener.heartbeat')),
        'connected_file' => env('POINTKEEPER_CONNECTED_FILE', storage_path('framework/listener.connected')),
        'memory_limit_mb' => (int) env('POINTKEEPER_LISTENER_MEMORY_MB', 128),
        'reconnect_max_seconds' => (int) env('POINTKEEPER_RECONNECT_MAX_SECONDS', 60),
    ],

];
