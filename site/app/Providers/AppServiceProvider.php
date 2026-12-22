<?php

namespace App\Providers;

use App\Shop\Cart;
use App\Shop\Catalog;
use App\Shop\DeliveryPricing;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One cart and one catalogue per request; the price list is read from config
        $this->app->scoped(Cart::class);
        $this->app->scoped(Catalog::class);
        $this->app->singleton(DeliveryPricing::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
