<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Group('Auth', 'Registro, inicio y cierre de sesión con tokens de Sanctum.')]
class PasswordResetController extends Controller
{
    #[Endpoint(
        title: 'Olvidé mi contraseña',
        description: 'Envía un enlace para restablecer la contraseña. Responde siempre igual, exista o no la cuenta y aunque el envío esté limitado, para no revelar qué correos están registrados. El enlace vence en 60 minutos. Límites: 3 por minuto por IP y 5 por hora por correo.'
    )]
    #[BodyParameter('email', 'Correo de la cuenta.', required: true, example: 'buyer@example.com')]
    #[ScrambleResponse(
        status: 200,
        description: 'Solicitud aceptada.',
        examples: [new Example([
            'message' => 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.',
            'data' => null,
            'meta' => [],
        ], 'Solicitud aceptada')]
    )]
    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        // The broker's status (sent, unknown user, throttled) is deliberately not exposed.
        Password::sendResetLink(['email' => $request->validated()['email']]);

        return response()->json([
            'message' => 'Si el correo está registrado, te enviamos un enlace para restablecer tu contraseña.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }

    #[Endpoint(
        title: 'Restablecer contraseña',
        description: 'Cambia la contraseña con el token del enlace enviado por correo. Cierra todas las sesiones abiertas de la cuenta y, como el enlace prueba que el correo es suyo, lo marca como confirmado.'
    )]
    #[BodyParameter('token', 'Token recibido en el enlace del correo.', required: true, example: 'a1b2c3...')]
    #[BodyParameter('email', 'Correo de la cuenta.', required: true, example: 'buyer@example.com')]
    #[BodyParameter('password', 'Nueva contraseña (8 a 255 caracteres).', required: true, example: 'nueva-clave-123')]
    #[BodyParameter('password_confirmation', 'Confirmación de la nueva contraseña.', required: true, example: 'nueva-clave-123')]
    #[ScrambleResponse(
        status: 200,
        description: 'Contraseña restablecida.',
        examples: [new Example([
            'message' => 'Tu contraseña se restableció. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => [],
        ], 'Contraseña restablecida')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'El token no es válido, venció o no corresponde a ese correo.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => ['token' => ['El enlace no es válido o ya expiró.']],
        ], 'Enlace no válido')]
    )]
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->safe()->only(['email', 'password', 'password_confirmation', 'token']),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                $user->markEmailAsVerified();
                $user->tokens()->delete();

                event(new PasswordReset($user));
            },
        );

        // An unknown email and a bad token get the same answer, so the endpoint cannot enumerate accounts.
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => ['El enlace no es válido o ya expiró.']]);
        }

        return response()->json([
            'message' => 'Tu contraseña se restableció. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }
}
