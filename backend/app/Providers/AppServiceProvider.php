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
        // Unauthenticated reads.
        RateLimiter::for('api-public', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        // Authenticated traffic, keyed per user so one user cannot exhaust another's budget.
        RateLimiter::for('api-private', fn (Request $request) => Limit::perMinute(60)->by((string) optional($request->user())->id ?: $request->ip()));

        // Login: key by email + IP, not IP alone, so one attacker cannot lock out
        // every user behind a shared NAT.
        RateLimiter::for('auth-login', function (Request $request) {
            $key = sprintf('auth-login:%s|%s', $request->input('email'), $request->ip());

            return Limit::perMinute(5)->by($key);
        });
    }
}
