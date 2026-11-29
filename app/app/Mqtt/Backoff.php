<?php

namespace App\Mqtt;

/**
 * How long the listener waits before its next reconnect attempt: doubling
 * from the initial delay, capped so a long broker outage is retried at a
 * steady pace rather than ever more rarely.
 */
final readonly class Backoff
{
    public function __construct(
        public int $initial = 1,
        public int $max = 60,
    ) {}

    /** Seconds to wait before retry number $attempt (1-based). */
    public function delay(int $attempt): int
    {
        $exponent = min(max($attempt - 1, 0), 30);

        return min($this->initial * (2 ** $exponent), $this->max);
    }
}
