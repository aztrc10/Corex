<?php

use App\Exceptions\Problem;
use App\Exceptions\RequestNotPersistedException;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use App\Services\Fsrs\FsrsServiceException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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

        $middleware->append(SecurityHeaders::class);

        // There is no login page to redirect guests to: they always get a 401.
        $middleware->redirectGuestsTo(fn (): ?string => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // An API must never answer a JSON client with an HTML error page.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson()
        );

        // Only framework exceptions are rendered here; the errors this API raises on purpose carry
        // their own render() (see App\Exceptions\ProblemException).
        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return Problem::response(
                'unauthenticated',
                'No autenticado',
                Response::HTTP_UNAUTHORIZED,
                'Tu sesión no es válida o expiró. Inicia sesión de nuevo.',
            );
        });

        // Every 404 answers problem+json: the ones controllers raise with abort() and the ones the
        // framework raises on an unmatched route. Returning null lets web requests fall back to
        // Laravel's default rendering.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            // Only a controller's own abort() message is shown; an unmatched route or a missing model
            // would otherwise echo the request path or the model class name.
            $isIntentional = $request->route() !== null
                && ! $exception->getPrevious() instanceof ModelNotFoundException;

            return Problem::response(
                'not-found',
                'Recurso no encontrado',
                Response::HTTP_NOT_FOUND,
                ($isIntentional ? $exception->getMessage() : '') ?: 'El recurso solicitado no existe.',
            );
        });

        // Validation lives here too: FormRequests no longer override failedValidation(), so the
        // ValidationException reaches this handler instead of short-circuiting it.
        $exceptions->render(function (ValidationException $exception, Request $request) {
            return Problem::response(
                'validation-error',
                'Los datos enviados no son válidos',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'Revisa los datos enviados e inténtalo de nuevo.',
                ['errors' => $exception->errors()],
            );
        });

        // A tampered, expired or unsigned emailed link (the `signed` middleware).
        $exceptions->render(function (InvalidSignatureException $exception, Request $request) {
            return Problem::response(
                'invalid-link',
                'Enlace no válido',
                Response::HTTP_FORBIDDEN,
                'El enlace no es válido o ya expiró.',
            );
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            $retryAfter = (int) ($exception->getHeaders()['Retry-After'] ?? 60);

            return Problem::response(
                'rate-limit-exceeded',
                'Demasiadas solicitudes',
                Response::HTTP_TOO_MANY_REQUESTS,
                'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
                ['retry_after' => $retryAfter],
                $exception->getHeaders(),
            );
        });

        // The FSRS microservice is down: nothing was saved, ask the user to retry. This one stays
        // here on purpose: an outage must keep reaching the logs, which HttpException would skip.
        $exceptions->render(function (FsrsServiceException $exception, Request $request) {
            return Problem::response(
                'fsrs-unavailable',
                'Servicio no disponible',
                Response::HTTP_SERVICE_UNAVAILABLE,
                'No pudimos registrar tu reporte en este momento. Inténtalo de nuevo en unos segundos.',
            );
        });

        // An auth request could not be stored (mail queue or password transaction). The detail stays
        // neutral: it never names the provider nor reveals whether the account exists.
        $exceptions->render(function (RequestNotPersistedException $exception, Request $request) {
            return Problem::response(
                'service-unavailable',
                'Servicio no disponible',
                Response::HTTP_SERVICE_UNAVAILABLE,
                'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.',
            );
        });
    })->create();
