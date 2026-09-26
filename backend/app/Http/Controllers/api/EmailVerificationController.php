<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Symfony\Component\HttpFoundation\Response;

#[Group('Auth', 'Registro, inicio y cierre de sesión con tokens de Sanctum.')]
class EmailVerificationController extends Controller
{
    #[Endpoint(
        title: 'Confirmar correo',
        description: 'Confirma el correo de una cuenta con el enlace firmado que se envió por correo. El SPA recibe `id`, `hash`, `expires` y `signature` en su URL y llama a este endpoint con ellos. Es idempotente: confirmar una cuenta ya confirmada responde igual.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Correo confirmado.',
        examples: [new Example([
            'message' => 'Tu correo quedó confirmado. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => [],
        ], 'Correo confirmado')]
    )]
    #[ScrambleResponse(
        status: 403,
        description: 'El enlace fue alterado, venció o no tiene firma.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/invalid-link',
            'title' => 'Enlace no válido',
            'status' => 403,
            'detail' => 'El enlace no es válido o ya expiró.',
        ], 'Enlace no válido')]
    )]
    public function verify(string $id, string $hash): JsonResponse
    {
        $user = User::find($id);

        // The signature proves the link was issued by us; the hash binds it to the current email.
        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            throw new InvalidSignatureException;
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->json([
            'message' => 'Tu correo quedó confirmado. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }

    #[Endpoint(
        title: 'Reenviar correo de confirmación',
        description: 'Vuelve a enviar el enlace de confirmación. Responde siempre igual, exista o no la cuenta, y solo envía si la cuenta existe y aún no está confirmada. Límites: 3 por minuto por IP y 5 por hora por correo.'
    )]
    #[BodyParameter('email', 'Correo de la cuenta.', required: true, example: 'buyer@example.com')]
    #[ScrambleResponse(
        status: 202,
        description: 'Solicitud aceptada.',
        examples: [new Example([
            'message' => 'Si la cuenta existe y no está confirmada, te enviamos un nuevo enlace.',
            'data' => null,
            'meta' => [],
        ], 'Reenvío aceptado')]
    )]
    public function resend(ResendVerificationRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated()['email'])->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => 'Si la cuenta existe y no está confirmada, te enviamos un nuevo enlace.',
            'data' => null,
            'meta' => (object) [],
        ], Response::HTTP_ACCEPTED);
    }
}
