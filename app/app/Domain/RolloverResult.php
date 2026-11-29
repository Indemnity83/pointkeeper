<?php

namespace App\Domain;

/**
 * What one or more Rollovers did: the household dates processed (Y-m-d, in
 * order) and the Kids whose state changed, so the listener knows what to
 * republish.
 */
final readonly class RolloverResult
{
    /**
     * @param  list<string>  $dates
     * @param  list<int>  $kidIds
     */
    public function __construct(
        public array $dates = [],
        public array $kidIds = [],
    ) {}

    public function merge(self $other): self
    {
        return new self(
            [...$this->dates, ...$other->dates],
            array_values(array_unique([...$this->kidIds, ...$other->kidIds])),
        );
    }

    public function isEmpty(): bool
    {
        return $this->dates === [];
    }
}
