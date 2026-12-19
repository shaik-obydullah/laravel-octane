<?php

namespace App\Providers;

use Illuminate\Support\Facades\Cache;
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
        // Refreshed on a Swoole timer, not during a request. Every worker sees
        // the same value because the Octane cache is backed by a shared table.
        Cache::store('octane')->interval('exchange-rates', function (): array {
            return [
                'base' => 'USD',
                'rates' => [
                    'EUR' => 0.92,
                    'GBP' => 0.79,
                    'JPY' => 151.42,
                    'BDT' => 119.50,
                ],
                'refreshed_at' => now()->toIso8601String(),
            ];
        }, seconds: 10);
    }
}
