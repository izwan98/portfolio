<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Kod Rahsia polls about once a second. Limit per player token so friends
        // sharing one Wi-Fi (one IP) don't throttle each other.
        RateLimiter::for('kod-rahsia', fn (Request $request) => Limit::perMinute(240)
            ->by(sha1($request->header('X-KR-Token') ?: $request->ip())));
    }
}
