<?php

namespace App\Providers;

use App\Gateways\GatewayManager;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One manager instance; it resolves the concrete (mock) gateway per channel.
        // Tests rebind MockSmsGateway/MockEmailGateway in the container to control outcomes.
        $this->app->singleton(GatewayManager::class);
    }

    public function boot(): void
    {
        // Limiter backing the `throttle:api` middleware applied to API routes.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));
    }
}
