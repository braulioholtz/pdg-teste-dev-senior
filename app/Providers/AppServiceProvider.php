<?php

namespace App\Providers;

use App\Services\Alerts\Adapters\EmailAlertAdapter;
use App\Services\Alerts\Adapters\FallbackAlertAdapter;
use App\Services\Alerts\Adapters\SatelliteAlertAdapter;
use App\Services\Alerts\Adapters\SmsAlertAdapter;
use App\Services\Alerts\AlertChannelRegistry;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AlertChannelRegistry::class, function ($app) {
            $registry = new AlertChannelRegistry($app);
            $registry->register('email', EmailAlertAdapter::class)
                ->register('sms', SmsAlertAdapter::class)
                ->register('satellite', SatelliteAlertAdapter::class)
                ->register('fallback', FallbackAlertAdapter::class);
            return $registry;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void {}
}
