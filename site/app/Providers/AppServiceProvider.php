<?php

namespace App\Providers;

use App\Http\Middleware\EnsureStaff;
use App\Http\Middleware\OpsArabic;
use App\Shop\Cart;
use App\Shop\Catalog;
use App\Shop\DeliveryPricing;
use App\Shop\ShopSettings;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        // Settings saved from the web admin are laid over config/shop.php
        ShopSettings::apply();

        // Livewire updates on the live orders screen go through the same checks as the page itself
        Livewire::addPersistentMiddleware([EnsureStaff::class, OpsArabic::class]);
    }
}
