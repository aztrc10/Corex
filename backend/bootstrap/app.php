<?php

use App\Exceptions\Problem;
use App\Exceptions\RequestNotPersistedException;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use App\Models\ExternalProblem;
use App\Models\Pattern;
use App\Models\Problem as ProblemModel;
use App\Models\Report;
use App\Services\Fsrs\FsrsServiceException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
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

        // The role check must run before route model binding: otherwise a caller from the other zone
        // could tell existing records apart (404) from missing ones before being refused (403).
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureUserHasRole::class);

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

            // A route-bound model that does not exist names its kind, never its class. Otherwise only a
            // controller's own abort() message is shown: an unmatched route would echo the request path.
            $missingModel = $exception->getPrevious() instanceof ModelNotFoundException
                ? $exception->getPrevious()->getModel()
                : null;

            $detail = match ($missingModel) {
                Pattern::class => 'El patrón solicitado no existe.',
                ProblemModel::class => 'El problema solicitado no existe.',
                Report::class => 'El report solicitado no existe.',
                ExternalProblem::class => 'El candidato solicitado no existe.',
                null => $request->route() !== null ? $exception->getMessage() : '',
                default => '',
            };

            return Problem::response(
                'not-found',
                'Recurso no encontrado',
                Response::HTTP_NOT_FOUND,
                $detail ?: 'El recurso solicitado no existe.',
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

        // Validation checks uniqueness first; the unique index is the real guarantee when two writes race.
        $exceptions->render(function (UniqueConstraintViolationException $exception, Request $request) {
            return Problem::response(
                'conflict',
                'Conflicto',
                Response::HTTP_CONFLICT,
                'El recurso entra en conflicto con uno existente. Revisa los datos e inténtalo de nuevo.',
            );
        });

        // Another request still holds the atomic lock that serializes writes on the same resource.
        $exceptions->render(function (LockTimeoutException $exception, Request $request) {
            return Problem::response(
                'request-in-progress',
                'Solicitud en curso',
                Response::HTTP_CONFLICT,
                'Otra solicitud sobre este recurso sigue en proceso. Inténtalo de nuevo en unos segundos.',
            );
        });

        // Any other HTTP error (405, a denied policy, 413...). The framework message is English and may
        // name internals, so each status gets a fixed Spanish type, title and detail instead.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            [$type, $title, $detail] = match ($exception->getStatusCode()) {
                Response::HTTP_FORBIDDEN => ['forbidden', 'Acceso denegado', 'No tienes permisos para acceder a este recurso.'],
                Response::HTTP_METHOD_NOT_ALLOWED => ['method-not-allowed', 'Método no permitido', 'Este recurso no admite el método HTTP usado.'],
                Response::HTTP_REQUEST_ENTITY_TOO_LARGE => ['payload-too-large', 'Solicitud demasiado grande', 'La solicitud supera el tamaño permitido.'],
                Response::HTTP_SERVICE_UNAVAILABLE => ['service-unavailable', 'Servicio no disponible', 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.'],
                default => ['http-error', 'Error en la solicitud', 'No pudimos procesar tu solicitud.'],
            };

            return Problem::response($type, $title, $exception->getStatusCode(), $detail, headers: $exception->getHeaders());
        });

        // Last resort: an unexpected failure answers a generic 500 with no internals, even in debug. It is
        // still reported; rendering does not affect logging.
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($exception instanceof HttpResponseException) {
                return null;
            }

            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return Problem::response(
                'server-error',
                'Error interno',
                Response::HTTP_INTERNAL_SERVER_ERROR,
                'Ocurrió un error inesperado. Inténtalo de nuevo más tarde.',
            );
        });
    })->create();
