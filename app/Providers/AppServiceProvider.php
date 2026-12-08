<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(function () {
            return Password::min(8)->letters()->numbers();
        });

        RateLimiter::for('login-ip', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip());
        });

        Event::listen(
            \App\Events\StockLevelChanged::class,
            \App\Listeners\EvaluateStockAlert::class,
        );

        \App\Models\RawMaterial::observe(\App\Observers\RawMaterialObserver::class);
        \App\Models\ProductVariant::observe(\App\Observers\ProductVariantObserver::class);
    }
}
