<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Notifications\PasswordChangedNotification;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;

#[Group('Auth', 'Registro, inicio y cierre de sesión con tokens de Sanctum.')]
class PasswordController extends Controller
{
    #[Endpoint(
        title: 'Cambiar contraseña',
        description: 'Cambia la contraseña del usuario autenticado. Pide la contraseña actual, mantiene la sesión desde la que se hace el cambio y cierra todas las demás. Envía un aviso por correo.'
    )]
    #[BodyParameter('current_password', 'Contraseña actual.', required: true, example: 'password123')]
    #[BodyParameter('password', 'Nueva contraseña (8 a 255 caracteres, distinta de la actual).', required: true, example: 'nueva-clave-123')]
    #[BodyParameter('password_confirmation', 'Confirmación de la nueva contraseña.', required: true, example: 'nueva-clave-123')]
    #[ScrambleResponse(
        status: 200,
        description: 'Contraseña cambiada.',
        examples: [new Example([
            'message' => 'Tu contraseña se actualizó. Cerramos tus otras sesiones.',
            'data' => null,
            'meta' => [],
        ], 'Contraseña cambiada')]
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
    public function update(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        $user->forceFill(['password' => $request->validated()['password']])->save();

        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        $user->notify(new PasswordChangedNotification);

        return response()->json([
            'message' => 'Tu contraseña se actualizó. Cerramos tus otras sesiones.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }
}
