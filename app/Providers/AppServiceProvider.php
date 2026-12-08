<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\StockLevelChanged::class,
            \App\Listeners\EvaluateStockAlert::class,
        );

        \App\Models\RawMaterial::observe(\App\Observers\RawMaterialObserver::class);
        \App\Models\ProductVariant::observe(\App\Observers\ProductVariantObserver::class);
    }
}
