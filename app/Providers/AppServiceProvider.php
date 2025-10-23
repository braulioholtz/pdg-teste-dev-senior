<?php

namespace App\Providers;

use App\Models\InstrumentCalibration;
use App\Observers\InstrumentCalibrationObserver;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        InstrumentCalibration::observe(InstrumentCalibrationObserver::class);
    }
}
