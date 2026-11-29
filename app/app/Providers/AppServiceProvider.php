<?php

namespace App\Providers;

use App\Domain\HouseholdClock;
use App\Models\HouseholdSettings;
use App\Mqtt\NullRepublisher;
use App\Mqtt\Republisher;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HouseholdClock::class, fn () => HouseholdSettings::current()->clock());
        $this->app->bind(Republisher::class, NullRepublisher::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
