<?php

namespace App\Mqtt;

/**
 * Publishes Home Assistant discovery, state and attributes for the Kids and
 * the household (spec, "MQTT contract"). The listener calls it on connect,
 * on HA's birth message and after a Rollover changes Kids.
 */
interface StatePublisher
{
    /** Discovery, state and attributes for every Kid and the household. */
    public function publishAll(): void;

    /**
     * State and attributes for these Kids and the household.
     *
     * @param  list<int>  $kidIds
     */
    public function publishKids(array $kidIds): void;
}
