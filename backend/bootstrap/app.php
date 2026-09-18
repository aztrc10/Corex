<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Services\Fsrs\FsrsServiceException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register middleware aliases here so routes can reference them by name.
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        // There is no login page to redirect guests to: they always get a 401.
        $middleware->redirectGuestsTo(fn (): ?string => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An API must never answer a JSON client with an HTML error page.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson()
        );

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return response()->json([
                'type' => 'https://corex.app/problems/unauthenticated',
                'title' => 'No autenticado',
                'status' => 401,
                'detail' => 'Tu sesión no es válida o expiró. Inicia sesión de nuevo.',
            ], 401, ['Content-Type' => 'application/problem+json']);
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            return response()->json([
                'type' => 'https://corex.app/problems/rate-limit-exceeded',
                'title' => 'Demasiadas solicitudes',
                'status' => 429,
                'detail' => 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
                'retry_after' => (int) ($exception->getHeaders()['Retry-After'] ?? 60),
            ], 429, [...$exception->getHeaders(), 'Content-Type' => 'application/problem+json']);
        });

        // The FSRS microservice is down: nothing was saved, ask the user to retry.
        $exceptions->render(function (FsrsServiceException $exception, Request $request) {
            return response()->json([
                'type' => 'https://corex.app/problems/fsrs-unavailable',
                'title' => 'Servicio no disponible',
                'status' => 503,
                'detail' => 'No pudimos registrar tu reporte en este momento. Inténtalo de nuevo en unos segundos.',
            ], 503, ['Content-Type' => 'application/problem+json']);
        });
    })->create();
