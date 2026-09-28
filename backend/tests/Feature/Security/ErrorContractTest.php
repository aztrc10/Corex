<?php

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Errors outside the catalog still answer problem+json
|--------------------------------------------------------------------------
*/

it('answers an unsupported method with a 405 problem that keeps the Allow header', function (): void {
    $this->putJson('/api/user/overview')
        ->assertMethodNotAllowed()
        ->assertExactJson([
            'type' => 'https://corex.app/problems/method-not-allowed',
            'title' => 'Método no permitido',
            'status' => 405,
            'detail' => 'Este recurso no admite el método HTTP usado.',
        ])
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertHeader('Allow', 'GET, HEAD');
});

it('maps other HTTP errors to a fixed problem per status', function (Closure $failure, int $status, string $type, string $title, string $detail): void {
    Route::get('/api/test/http-error', $failure);

    $this->getJson('/api/test/http-error')
        ->assertStatus($status)
        ->assertExactJson([
            'type' => "https://corex.app/problems/{$type}",
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ])
        ->assertHeader('Content-Type', 'application/problem+json');
})->with([
    'denied policy' => [fn () => throw new AuthorizationException('This action is unauthorized.'), 403, 'forbidden', 'Acceso denegado', 'No tienes permisos para acceder a este recurso.'],
    'payload too large' => [fn () => abort(413, 'Internal size details'), 413, 'payload-too-large', 'Solicitud demasiado grande', 'La solicitud supera el tamaño permitido.'],
    'maintenance' => [fn () => abort(503), 503, 'service-unavailable', 'Servicio no disponible', 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.'],
    'unmapped status' => [fn () => abort(418, 'I am a teapot'), 418, 'http-error', 'Error en la solicitud', 'No pudimos procesar tu solicitud.'],
]);

it('answers an unexpected failure with a generic 500 problem, without internals even in debug, and still reports it', function (): void {
    Exceptions::fake();
    config(['app.debug' => true]);
    Route::get('/api/test/crash', fn () => throw new RuntimeException('Secret database path /var/lib/data'));

    $this->getJson('/api/test/crash')
        ->assertInternalServerError()
        ->assertExactJson([
            'type' => 'https://corex.app/problems/server-error',
            'title' => 'Error interno',
            'status' => 500,
            'detail' => 'Ocurrió un error inesperado. Inténtalo de nuevo más tarde.',
        ])
        ->assertHeader('Content-Type', 'application/problem+json');

    Exceptions::assertReported(RuntimeException::class);
});
