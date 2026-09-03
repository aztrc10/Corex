<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api-public', function (Request $request) {
            return Limit::perMinute(120)->by($request->ip());
        });

        RateLimiter::for('api-private', function (Request $request) {
            return Limit::perMinute(60)->by((string) optional($request->user())->id ?: $request->ip());
        });

        RateLimiter::for('auth-login', function (Request $request) {
            $key = sprintf('auth-login:%s|%s', $request->input('email'), $request->ip());

            return Limit::perMinute(5)
                ->by($key)
                ->response(function () {
                    return response()->json([
                        'type' => 'https://corex.app/problems/rate-limit-exceeded',
                        'title' => 'Demasiados intentos de inicio de sesión',
                        'status' => 429,
                        'detail' => 'Demasiados intentos de inicio de sesión. Intenta de nuevo en un minuto.',
                        'retry_after' => 60,
                    ], 429, ['Content-Type' => 'application/problem+json', 'Retry-After' => '60']);
                });
        });

        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perMinute(3)
                ->by($request->ip())
                ->response(function () {
                    return response()->json([
                        'type' => 'https://corex.app/problems/rate-limit-exceeded',
                        'title' => 'Demasiados intentos de registro',
                        'status' => 429,
                        'detail' => 'Demasiados intentos de registro. Intenta de nuevo en un minuto.',
                        'retry_after' => 60,
                    ], 429, ['Content-Type' => 'application/problem+json', 'Retry-After' => '60']);
                });
        });
    }
}
