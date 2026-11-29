<?php

namespace App\Mqtt;

use Illuminate\Support\Facades\Log;

/**
 * Routes each message the listener receives. Home Assistant's birth message
 * republishes everything; card commands are logged and ignored until Task and
 * Bounty commands land (ticket 14).
 */
class MessageDispatcher
{
    public function dispatch(string $topic, string $message): void
    {
        if ($topic === Topics::HA_STATUS) {
            if ($message === 'online') {
                app(StatePublisher::class)->publishAll();
            }

            return;
        }

        Log::info("MQTT command ignored: {$topic}", ['payload' => $message]);
    }
}
