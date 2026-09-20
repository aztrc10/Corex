<?php

use App\Exceptions\Problem;
use Illuminate\Http\Response;
use Tests\TestCase;

// The factory uses the response() helper, so it needs the app booted. It touches no database.
uses(TestCase::class);

it('builds an RFC 9457 problem detail', function (): void {
    $response = Problem::response(
        'not-found',
        'Recurso no encontrado',
        Response::HTTP_NOT_FOUND,
        'El patrón solicitado no existe.',
    );
    $body = $response->getData(true);

    expect($body)->toBe([
        'type' => 'https://corex.app/problems/not-found',
        'title' => 'Recurso no encontrado',
        'status' => 404,
        'detail' => 'El patrón solicitado no existe.',
    ])->and($response->headers->get('Content-Type'))->toBe('application/problem+json');
});

// RFC 9457 section 3.1.2: generators MUST use the same status code in the actual HTTP response.
it('keeps the status of the body and of the response in sync', function (int $status): void {
    $response = Problem::response('forbidden', 'Acceso denegado', $status, 'Sin permisos.');

    expect($response->getStatusCode())->toBe($status)
        ->and($response->getData(true)['status'])->toBe($status);
})->with([401, 403, 422, 429, 503]);

it('merges type-specific extension members', function (): void {
    $body = Problem::response(
        'validation-error',
        'Los datos enviados no son válidos',
        Response::HTTP_UNPROCESSABLE_ENTITY,
        'Revisa los datos enviados e inténtalo de nuevo.',
        ['errors' => ['email' => ['El correo es obligatorio.']]],
    )->getData(true);

    expect($body['errors'])->toBe(['email' => ['El correo es obligatorio.']])
        ->and($body['type'])->toBe('https://corex.app/problems/validation-error');
});

it('adds extra headers without dropping the media type', function (): void {
    $response = Problem::response(
        'rate-limit-exceeded',
        'Demasiadas solicitudes',
        Response::HTTP_TOO_MANY_REQUESTS,
        'Intenta de nuevo en un minuto.',
        ['retry_after' => 60],
        ['Retry-After' => '60'],
    );

    expect($response->headers->get('Retry-After'))->toBe('60')
        ->and($response->headers->get('Content-Type'))->toBe('application/problem+json');
});
