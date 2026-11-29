<?php

namespace App\Providers;

use App\Domain\HouseholdClock;
use App\Mqtt\MqttGateway;
use App\Mqtt\OneShotGateway;
use App\Mqtt\RecordingGateway;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(HouseholdClock::class, fn () => HouseholdClock::fromConfig());

        // The mqtt:listen command rebinds this to its persistent connection.
        $this->app->singleton(MqttGateway::class, fn () => config('choreops.mqtt.host') && ! $this->app->runningUnitTests()
            ? new OneShotGateway
            : new RecordingGateway);
    }
}
