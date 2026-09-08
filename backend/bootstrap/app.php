<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Services\Fsrs\FsrsServiceException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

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
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An API must never answer a JSON client with an HTML error page.
        $exceptions->render(function (AccessDeniedHttpException $exception, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }

            return null;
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
