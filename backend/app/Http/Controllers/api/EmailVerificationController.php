<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Documentation\ProblemDocumentation;
use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Jobs\Auth\SendVerificationLink;
use App\Models\User;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

#[Group('Auth', 'Registro, inicio y cierre de sesión con tokens de Sanctum.')]
class EmailVerificationController extends Controller
{
    #[Endpoint(
        title: 'Confirmar correo',
        description: 'Confirma el correo de una cuenta con el enlace firmado que se envió por correo. El SPA recibe `id`, `hash`, `expires` y `signature` en su URL y llama a este endpoint con ellos. La firma prueba que el enlace lo emitió la API; no es autenticación y no requiere token. El enlace vence según `auth.verification.expire` (60 minutos por defecto). Es idempotente: confirmar una cuenta ya confirmada responde igual y no cambia la fecha de confirmación. Límite: 120 por minuto por IP.'
    )]
    #[PathParameter('id', 'Identificador de la cuenta.', type: 'integer', example: 1)]
    #[PathParameter('hash', 'SHA-1 del correo de la cuenta (40 caracteres hexadecimales).', type: 'string', example: '2c6ee24b09816a6f14f95d1698b24ead5e9e9ebd')]
    #[QueryParameter('expires', 'Momento de vencimiento del enlace, en segundos Unix. Forma parte de la firma.', required: true, type: 'integer', example: 1790000000)]
    #[QueryParameter('signature', 'Firma HMAC-SHA256 del enlace (64 caracteres hexadecimales).', required: true, type: 'string', example: '7f0c1e5b9a3d4c2e8f6a1b0d9c8e7f6a5b4c3d2e1f0a9b8c7d6e5f4a3b2c1d0e')]
    #[ScrambleResponse(
        status: 200,
        description: 'Correo confirmado, o ya lo estaba.',
        type: ProblemDocumentation::EMPTY_ENVELOPE,
        examples: [new Example([
            'message' => 'Tu correo quedó confirmado. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => new stdClass,
        ], 'Correo confirmado')]
    )]
    #[ScrambleResponse(
        status: 403,
        description: 'El enlace fue alterado, venció, no tiene firma o no corresponde al correo actual.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/invalid-link',
            'title' => 'Enlace no válido',
            'status' => 403,
            'detail' => 'El enlace no es válido o ya expiró.',
        ], 'Enlace no válido')]
    )]
    #[ScrambleResponse(
        status: 429,
        description: 'Límite de solicitudes excedido.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/rate-limit-exceeded',
            'title' => 'Demasiadas solicitudes',
            'status' => 429,
            'detail' => 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
            'retry_after' => 60,
        ], 'Demasiadas solicitudes')]
    )]
    public function verify(string $id, string $hash): JsonResponse
    {
        // The row lock turns "is it verified?" and the write into one step, so concurrent clicks on
        // the same link record the date and fire Verified exactly once.
        $verifiedUser = DB::transaction(function () use ($id, $hash): ?User {
            $user = ctype_digit($id) ? User::whereKey($id)->lockForUpdate()->first() : null;

            // The signature proves the link was issued by us; the hash binds it to the current email.
            if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
                throw new InvalidSignatureException;
            }

            if ($user->hasVerifiedEmail()) {
                return null;
            }

            $user->forceFill(['email_verified_at' => now()])->save();

            return $user;
        });

        if ($verifiedUser) {
            event(new Verified($verifiedUser));
        }

        return response()->json([
            'message' => 'Tu correo quedó confirmado. Ya puedes iniciar sesión.',
            'data' => null,
            'meta' => (object) [],
        ]);
    }

    #[Endpoint(
        title: 'Reenviar correo de confirmación',
        description: 'Acepta la solicitud y la deja en cola; el envío ocurre después, en el worker. Responde siempre igual, exista o no la cuenta, y solo envía si la cuenta existe y aún no está confirmada. Límites, compartidos con "Olvidé mi contraseña": 3 por minuto por IP y 5 por hora por correo.'
    )]
    #[BodyParameter('email', 'Correo de la cuenta (máximo 150 caracteres).', required: true, example: 'buyer@example.com')]
    #[ScrambleResponse(
        status: 202,
        description: 'Solicitud aceptada y en cola; no indica si la cuenta existe.',
        type: ProblemDocumentation::EMPTY_ENVELOPE,
        examples: [new Example([
            'message' => 'Si la cuenta existe y no está confirmada, te enviamos un nuevo enlace.',
            'data' => null,
            'meta' => new stdClass,
        ], 'Reenvío aceptado')]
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
    public function resend(ResendVerificationRequest $request): JsonResponse
    {
        $this->queueOrFail(new SendVerificationLink($request->validated()['email']));

        return response()->json([
            'message' => 'Si la cuenta existe y no está confirmada, te enviamos un nuevo enlace.',
            'data' => null,
            'meta' => (object) [],
        ], Response::HTTP_ACCEPTED);
    }
}
