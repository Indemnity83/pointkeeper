<?php

namespace App\Mqtt;

use App\Models\Heartbeat;
use App\Models\Rollover;
use Carbon\CarbonImmutable;

/**
 * What the web side can tell about the listener: when it last beat, whether it
 * holds the broker connection, and the last Rollover it processed. The
 * connected marker must sit on the volume both containers share (/data in the
 * image) for the web container to see it.
 */
class ListenerStatus
{
    /** The listener touches its connected marker every tick while connected; older than this, it isn't. Matches the compose healthcheck. */
    public const FRESH_SECONDS = 90;

    public function lastHeartbeat(): ?CarbonImmutable
    {
        return Heartbeat::query()->latest('beat_at')->first()?->beat_at;
    }

    public function connected(): bool
    {
        $file = config('mqtt.listener.connected_file');

        clearstatcache(true, $file);
        $touched = @filemtime($file);

        return $touched !== false && CarbonImmutable::now()->getTimestamp() - $touched < self::FRESH_SECONDS;
    }

    public function lastRollover(): ?Rollover
    {
        return Rollover::query()->latest('household_date')->first();
    }
}
