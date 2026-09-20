<?php

namespace App\Providers;

use App\Exceptions\Problem;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
                    return Problem::response(
                        'rate-limit-exceeded',
                        'Demasiadas solicitudes',
                        Response::HTTP_TOO_MANY_REQUESTS,
                        'Demasiados intentos de inicio de sesión. Intenta de nuevo en un minuto.',
                        ['retry_after' => 60],
                        ['Retry-After' => '60'],
                    );
                });
        });

        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perMinute(3)
                ->by($request->ip())
                ->response(function () {
                    return Problem::response(
                        'rate-limit-exceeded',
                        'Demasiadas solicitudes',
                        Response::HTTP_TOO_MANY_REQUESTS,
                        'Demasiados intentos de registro. Intenta de nuevo en un minuto.',
                        ['retry_after' => 60],
                        ['Retry-After' => '60'],
                    );
                });
        });
    }
}
