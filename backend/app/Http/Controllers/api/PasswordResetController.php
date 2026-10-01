<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Documentation\ProblemDocumentation;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Services\Auth\AccountRecoveryMail;
use App\Services\Auth\ResetPassword;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use stdClass;

#[Group('Auth', 'Registro, inicio y cierre de sesión con tokens de Sanctum.')]
class PasswordResetController extends Controller
{
    #[Endpoint(
        title: 'Olvidé mi contraseña',
        description: 'Acepta la solicitud y la deja en cola; el worker busca la cuenta y envía el enlace después. Responde siempre igual, exista o no la cuenta y aunque el envío quede limitado, para no revelar qué correos están registrados. El enlace vence según `auth.passwords.users.expire` (60 minutos por defecto) y pedir uno nuevo invalida el anterior. Límites, compartidos con "Reenviar correo de confirmación": 3 por minuto por IP y 5 por hora por correo.'
    )]
    #[BodyParameter('email', 'Correo de la cuenta (máximo 150 caracteres).', required: true, example: 'buyer@example.com')]
    #[ScrambleResponse(
        status: 200,
        description: 'Solicitud aceptada y en cola; no indica si la cuenta existe.',
        type: ProblemDocumentation::EMPTY_ENVELOPE,
        examples: [new Example([
            'message' => 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.',
            'data' => null,
            'meta' => new stdClass,
        ], 'Solicitud aceptada')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'El correo falta o no es válido.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => ['email' => ['El correo debe ser una dirección válida.']],
        ], 'Error de validación')]
    )]
    #[ScrambleResponse(
        status: 429,
        description: 'Límite de envíos por IP o por correo excedido.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/rate-limit-exceeded',
            'title' => 'Demasiadas solicitudes',
            'status' => 429,
            'detail' => 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
            'retry_after' => 60,
        ], 'Demasiadas solicitudes de correo')]
    )]
    #[ScrambleResponse(
        status: 503,
        description: 'La solicitud no pudo dejarse en cola; no se enviará nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/service-unavailable',
            'title' => 'Servicio no disponible',
            'status' => 503,
            'detail' => 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.',
        ], 'Servicio no disponible')]
    )]
    public function forgot(ForgotPasswordRequest $request, AccountRecoveryMail $mail): JsonResponse
    {
        $mail->sendPasswordResetLink($request->validated()['email']);

        return response()->json([
            'message' => 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }

    #[Endpoint(
        title: 'Restablecer contraseña',
        description: 'Cambia la contraseña con el token del enlace enviado por correo. El token se consume en la misma transacción que el cambio: sirve una sola vez, y un enlace sustituido por otro más nuevo deja de servir. Cierra todas las sesiones abiertas de la cuenta y no inicia sesión. Como el enlace prueba que el correo es suyo, lo marca como confirmado si aún no lo estaba, sin cambiar una fecha de confirmación existente. Límites propios, separados de los envíos: 3 por minuto por IP y 5 por hora por correo.'
    )]
    #[BodyParameter('token', 'Token recibido en el enlace del correo: 64 caracteres hexadecimales.', required: true, example: '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08')]
    #[BodyParameter('email', 'Correo de la cuenta (máximo 150 caracteres).', required: true, example: 'buyer@example.com')]
    #[BodyParameter('password', 'Nueva contraseña (8 a 255 caracteres).', required: true, example: 'nueva-clave-123')]
    #[BodyParameter('password_confirmation', 'Confirmación de la nueva contraseña; debe coincidir con `password`.', required: true, example: 'nueva-clave-123')]
    #[ScrambleResponse(
        status: 200,
        description: 'Contraseña restablecida; todas las sesiones quedaron cerradas.',
        type: ProblemDocumentation::EMPTY_ENVELOPE,
        examples: [new Example([
            'message' => 'Tu contraseña se restableció. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => new stdClass,
        ], 'Contraseña restablecida')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'El token no es válido, venció, ya se usó o no corresponde a ese correo; o la nueva contraseña no es válida.',
        mediaType: 'application/problem+json',
        examples: [
            new Example([
                'type' => 'https://corex.app/problems/validation-error',
                'title' => 'Los datos enviados no son válidos',
                'status' => 422,
                'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
                'errors' => ['token' => ['El enlace no es válido o ya expiró.']],
            ], 'Enlace no válido'),
            new Example([
                'type' => 'https://corex.app/problems/validation-error',
                'title' => 'Los datos enviados no son válidos',
                'status' => 422,
                'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
                'errors' => ['password' => ['La confirmación de la contraseña no coincide.']],
            ], 'Contraseña no válida'),
        ]
    )]
    #[ScrambleResponse(
        status: 429,
        description: 'Límite de intentos de restablecimiento por IP o por correo excedido.',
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
        description: 'El cambio no pudo guardarse; la contraseña y el token quedan como estaban.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/service-unavailable',
            'title' => 'Servicio no disponible',
            'status' => 503,
            'detail' => 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.',
        ], 'Servicio no disponible')]
    )]
    public function reset(ResetPasswordRequest $request, ResetPassword $resetPassword): JsonResponse
    {
        $resetPassword->handle($request->safe()->only(['email', 'password', 'password_confirmation', 'token']));

        return response()->json([
            'message' => 'Tu contraseña se restableció. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }
}
