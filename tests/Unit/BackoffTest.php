<?php

use App\Mqtt\Backoff;

it('doubles the reconnect delay after each failed attempt up to a cap', function (int $attempt, int $seconds) {
    expect((new Backoff(initial: 1, max: 60))->delay($attempt))->toBe($seconds);
})->with([
    'first retry' => [1, 1],
    'second retry' => [2, 2],
    'fourth retry' => [4, 8],
    'sixth retry' => [6, 32],
    'seventh retry hits the cap' => [7, 60],
    'long outage stays at the cap' => [40, 60],
]);
