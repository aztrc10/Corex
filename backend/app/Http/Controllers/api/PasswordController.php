<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Documentation\ProblemDocumentation;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Services\Auth\ChangePassword;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use stdClass;

#[Group('Auth', 'Registro, inicio y cierre de sesión con tokens de Sanctum.')]
class PasswordController extends Controller
{
    #[Endpoint(
        title: 'Cambiar contraseña',
        description: 'Cambia la contraseña del usuario autenticado. Pide la contraseña actual, mantiene la sesión desde la que se hace el cambio, cierra todas las demás e invalida los enlaces de recuperación pendientes. El aviso por correo queda en cola junto con el cambio y se envía después; un fallo de envío no afecta a la respuesta. Límite: 5 por minuto por usuario.'
    )]
    #[BodyParameter('current_password', 'Contraseña actual.', required: true, example: 'password123')]
    #[BodyParameter('password', 'Nueva contraseña (8 a 255 caracteres, distinta de la actual).', required: true, example: 'nueva-clave-123')]
    #[BodyParameter('password_confirmation', 'Confirmación de la nueva contraseña; debe coincidir con `password`.', required: true, example: 'nueva-clave-123')]
    #[ScrambleResponse(
        status: 200,
        description: 'Contraseña cambiada.',
        type: ProblemDocumentation::EMPTY_ENVELOPE,
        examples: [new Example([
            'message' => 'Tu contraseña se actualizó. Cerramos tus otras sesiones.',
            'data' => null,
            'meta' => new stdClass,
        ], 'Contraseña cambiada')]
    )]
    #[ScrambleResponse(
        status: 401,
        description: 'El token no fue enviado, ya no es válido o fue revocado por un restablecimiento simultáneo.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/unauthenticated',
            'title' => 'No autenticado',
            'status' => 401,
            'detail' => 'Tu sesión no es válida o expiró. Inicia sesión de nuevo.',
        ], 'Sin token válido')]
    )]
    #[ScrambleResponse(
        status: 403,
        description: 'La cuenta está desactivada o su correo no está confirmado.',
        mediaType: 'application/problem+json',
        examples: [
            new Example([
                'type' => 'https://corex.app/problems/account-inactive',
                'title' => 'Cuenta desactivada',
                'status' => 403,
                'detail' => 'Tu cuenta está desactivada. Contacta a un administrador.',
            ], 'Cuenta desactivada'),
            new Example([
                'type' => 'https://corex.app/problems/email-not-verified',
                'title' => 'Correo sin confirmar',
                'status' => 403,
                'detail' => 'Confirma tu correo antes de continuar. Revisa tu bandeja de entrada.',
            ], 'Correo sin confirmar'),
        ]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'La contraseña actual no es correcta o la nueva no es válida.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => ['current_password' => ['La contraseña actual no es correcta.']],
        ], 'Error de validación')]
    )]
    #[ScrambleResponse(
        status: 429,
        description: 'Límite de cambios de contraseña excedido.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/rate-limit-exceeded',
            'title' => 'Demasiadas solicitudes',
            'status' => 429,
            'detail' => 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
            'retry_after' => 60,
        ], 'Demasiados intentos')]
    )]
    #[ScrambleResponse(
        status: 503,
        description: 'El cambio no pudo guardarse; la contraseña y las sesiones quedan como estaban.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/service-unavailable',
            'title' => 'Servicio no disponible',
            'status' => 503,
            'detail' => 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.',
        ], 'Servicio no disponible')]
    )]
    public function update(UpdatePasswordRequest $request, ChangePassword $changePassword): JsonResponse
    {
        $data = $request->validated();

        $changePassword->handle(
            $request->user(),
            $request->user()->currentAccessToken()->getKey(),
            $data['current_password'],
            $data['password'],
        );

        return response()->json([
            'message' => 'Tu contraseña se actualizó. Cerramos tus otras sesiones.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }
}
