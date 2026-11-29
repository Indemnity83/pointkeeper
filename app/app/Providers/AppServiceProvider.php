<?php

namespace App\Providers;

use App\Domain\HouseholdClock;
use App\Models\HouseholdSettings;
use App\Mqtt\MqttGateway;
use App\Mqtt\NullStatePublisher;
use App\Mqtt\OneShotGateway;
use App\Mqtt\RecordingGateway;
use App\Mqtt\StatePublisher;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HouseholdClock::class, fn () => HouseholdSettings::current()->clock());

        // The web process publishes through one-shot connections; the listener
        // rebinds this to its own connection each time it connects.
        $this->app->scoped(MqttGateway::class, fn ($app) => filled(config('mqtt.host'))
            ? $app->make(OneShotGateway::class)
            : new RecordingGateway);

        $this->app->bind(StatePublisher::class, NullStatePublisher::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
