<?php

use App\Mqtt\MessageDispatcher;
use App\Mqtt\StatePublisher;
use App\Mqtt\Topics;

beforeEach(function () {
    $this->publisher = new class implements StatePublisher
    {
        public int $everything = 0;

        public function publishAll(): void
        {
            $this->everything++;
        }

        public function publishKids(array $kidIds): void {}
    };
    $this->app->instance(StatePublisher::class, $this->publisher);
});

it('republishes everything when Home Assistant announces it is online', function (string $message, int $republished) {
    app(MessageDispatcher::class)->dispatch(Topics::HA_STATUS, $message);

    expect($this->publisher->everything)->toBe($republished);
})->with([
    'birth message' => ['online', 1],
    'will message' => ['offline', 0],
]);
