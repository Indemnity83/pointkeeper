<?php

namespace App\Mqtt;

/**
 * Publishes nothing yet: sensor discovery, state and attributes land in
 * ticket 13, which binds a real StatePublisher in its place.
 */
class NullStatePublisher implements StatePublisher
{
    public function publishAll(): void {}

    public function publishKids(array $kidIds): void {}
}
