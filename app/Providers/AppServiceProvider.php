<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Pagination\Paginator;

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
        Paginator::useBootstrapFive();

        Gate::before(function ($user, $ability) {
            return $user->hasRole('super-admin') ? true : null;
        });

        // Automatically sync legacy base stocks into variants periodically without running on every request
        if (!$this->app->runningInConsole() && !request()->ajax() && !request()->expectsJson()) {
            $cacheKey = 'auto_sync_variant_stocks_checked';
            if (!\Illuminate\Support\Facades\Cache::has($cacheKey)) {
                \Illuminate\Support\Facades\Cache::put($cacheKey, true, now()->addHours(6));
                \App\Models\Product::autoSyncVariantStocks();
            }
        }
    }
}
