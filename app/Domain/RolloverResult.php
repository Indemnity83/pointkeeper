<?php

namespace App\Domain;

/**
 * What one or more Rollovers did: the household dates processed (Y-m-d, in
 * order). Any date processed means the listener republishes everything.
 */
final readonly class RolloverResult
{
    /** @param  list<string>  $dates */
    public function __construct(public array $dates = []) {}

    public function merge(self $other): self
    {
        return new self([...$this->dates, ...$other->dates]);
    }

    public function isEmpty(): bool
    {
        return $this->dates === [];
    }
}
