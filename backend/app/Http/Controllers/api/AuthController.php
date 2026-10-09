<?php

namespace App\Http\Controllers\api;

use App\Exceptions\RequestNotPersistedException;
use App\Http\Controllers\Controller;
use App\Http\Documentation\ProblemDocumentation;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Notifications\AccountAlreadyExistsNotification;
use App\Services\Auth\AuthenticateUser;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use stdClass;
use Symfony\Component\HttpFoundation\Response;

#[Group('Auth', 'Registro, inicio y cierre de sesión con tokens de Sanctum.')]
class AuthController extends Controller
{
    #[Endpoint(
        title: 'Registrar cuenta',
        description: 'Crea un usuario `user` y envía un correo de confirmación; no inicia sesión. Responde siempre igual exista o no el correo. Límite: 3 por minuto y 20 por hora por IP.'
    )]
    #[BodyParameter('name', 'Nombre del usuario.', required: true, example: 'Sinverificar1 Demo')]
    #[BodyParameter('username', 'Nombre de usuario único.', required: true, example: 'sinverificar1')]
    #[BodyParameter('email', 'Correo del usuario.', required: true, example: 'sinverificar1@corex.test')]
    #[BodyParameter('password', 'Contraseña (8 a 255 caracteres).', required: true, example: 'password')]
    #[BodyParameter('password_confirmation', 'Confirmación de la contraseña.', required: true, example: 'password')]
    #[ScrambleResponse(
        status: 202,
        description: 'Solicitud aceptada; se envió un correo.',
        type: ProblemDocumentation::EMPTY_ENVELOPE,
        examples: [new Example([
            'message' => 'Te enviamos un correo para confirmar tu cuenta.',
            'data' => null,
            'meta' => new stdClass,
        ], 'Registro aceptado')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'Error de validación del registro.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => [
                'username' => ['Ese nombre de usuario ya está en uso.'],
            ],
        ], 'Error de validación')]
    )]
    #[ScrambleResponse(
        status: 429,
        description: 'Límite de registros excedido.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/rate-limit-exceeded',
            'title' => 'Demasiadas solicitudes',
            'status' => 429,
            'detail' => 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
            'retry_after' => 60,
        ], 'Rate limit de registro')]
    )]
    #[ScrambleResponse(
        status: 503,
        description: 'El registro no pudo guardarse; no se creó la cuenta ni se envió ningún correo. La respuesta es la misma exista o no una cuenta con ese correo.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/service-unavailable',
            'title' => 'Servicio no disponible',
            'status' => 503,
            'detail' => 'No pudimos procesar tu solicitud en este momento. Inténtalo de nuevo en unos minutos.',
        ], 'Servicio no disponible')]
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        try {
            DB::transaction(function () use ($data): void {
                $existing = User::where('email', $data['email'])->first();

                if ($existing) {
                    $existing->notify(new AccountAlreadyExistsNotification);

                    return;
                }

                $user = User::create([
                    'name' => $data['name'],
                    'username' => $data['username'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                    'role' => 'user',
                ]);

                event(new Registered($user));
            });
        } catch (UniqueConstraintViolationException) {
            // A concurrent registration took the email first: answer exactly as if it existed.
        } catch (QueryException $exception) {
            throw new RequestNotPersistedException(previous: $exception);
        }

        return response()->json([
            'message' => 'Te enviamos un correo para confirmar tu cuenta.',
            'data' => null,
            'meta' => (object) [],
        ], Response::HTTP_ACCEPTED);
    }

    #[Endpoint(
        title: 'Iniciar sesión',
        description: 'Autentica por correo y contraseña. Un nuevo login del mismo `device_name` revoca su token anterior. Token de 8 horas por defecto (7 días con `remember=true`). Límites: 5 por minuto por cuenta y 20 por minuto por IP.'
    )]
    #[BodyParameter('email', 'Correo del usuario.', required: true, example: 'user@corex.test')]
    #[BodyParameter('password', 'Contraseña del usuario.', required: true, example: 'password')]
    #[BodyParameter('device_name', 'Nombre del dispositivo o cliente que usará el token. Si no se envía, se usa el User-Agent de la petición (o `api-client` si no trae uno).', required: false, example: 'postman')]
    #[BodyParameter('remember', 'Si es true, extiende la duración del token. Si es false o no se envía, usa expiración corta por defecto.', required: false, example: false)]
    #[ScrambleResponse(
        status: 200,
        description: 'Inicio de sesión exitoso.',
        examples: [new Example([
            'message' => 'Inicio de sesión exitoso.',
            'data' => [
                'id' => 2,
                'name' => 'User Demo',
                'username' => 'userdemo',
                'email' => 'user@corex.test',
                'role' => 'user',
                'status' => 'active',
                'has_completed_onboarding' => false,
                'practice' => null,
                'email_verified_at' => '2026-09-02T00:05:00.000000Z',
                'last_login_at' => '2026-09-02T08:00:00.000000Z',
                'created_at' => '2026-09-02T00:00:00.000000Z',
                'updated_at' => '2026-09-02T08:00:00.000000Z',
            ],
            'meta' => [
                'token' => '2|token_generado',
                'expires_at' => '2026-09-02T16:00:00.000000Z',
                'expires_in_minutes' => 480,
            ],
        ], 'Login exitoso')]
    )]
    #[ScrambleResponse(
        status: 401,
        description: 'Credenciales inválidas.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/invalid-credentials',
            'title' => 'Credenciales inválidas',
            'status' => 401,
            'detail' => 'Las credenciales no son correctas.',
        ], 'Credenciales inválidas')]
    )]
    #[ScrambleResponse(
        status: 403,
        description: 'La cuenta está desactivada o su correo aún no está confirmado; no se emite token. Solo se responde tras la contraseña correcta.',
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
        description: 'Error de validación del login.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => [
                'email' => ['El campo correo debe ser un correo válido.'],
            ],
        ], 'Error de validación')]
    )]
    #[ScrambleResponse(
        status: 429,
        description: 'Límite de intentos de login excedido.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/rate-limit-exceeded',
            'title' => 'Demasiadas solicitudes',
            'status' => 429,
            'detail' => 'Hiciste demasiadas solicitudes. Intenta de nuevo en unos segundos.',
            'retry_after' => 60,
        ], 'Rate limit de login')]
    )]
    public function login(LoginRequest $request, AuthenticateUser $authenticate): JsonResponse
    {
        $data = $request->validated();

        $issued = $authenticate->handle(
            $data['email'],
            $data['password'],
            $data['device_name'] ?? ($request->userAgent() ?: 'api-client'),
            (bool) ($data['remember'] ?? false),
            $request->ip(),
        );

        return (new UserResource($issued->user))
            ->additional([
                'message' => 'Inicio de sesión exitoso.',
                'meta' => [
                    'token' => $issued->plainTextToken,
                    /** @var Carbon|null */
                    'expires_at' => $issued->expiresAt,
                    'expires_in_minutes' => $issued->expiresInMinutes,
                ],
            ])
            ->response();
    }

    #[Endpoint(
        title: 'Cerrar sesión',
        description: 'Revoca el token de acceso con el que se autenticó la petición.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Sesión cerrada correctamente.',
        examples: [new Example([
            'message' => 'Sesión cerrada correctamente.',
        ], 'Logout exitoso')]
    )]
    #[ScrambleResponse(
        status: 401,
        description: 'El token no fue enviado o ya no es válido.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/unauthenticated',
            'title' => 'No autenticado',
            'status' => 401,
            'detail' => 'Tu sesión no es válida o expiró. Inicia sesión de nuevo.',
        ], 'Sin token válido')]
    )]
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        Log::info('auth.logout', [
            'user_id' => $request->user()->id,
            'token_id' => $token?->id,
            'token_name' => $token?->name,
            'ip' => $request->ip(),
        ]);

        $token?->delete();

        return response()->json([
            'message' => 'Sesión cerrada correctamente.',
        ]);
    }

    #[Endpoint(
        title: 'Usuario autenticado',
        description: 'Devuelve el perfil del usuario dueño del token.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Perfil del usuario autenticado.',
        examples: [new Example([
            'message' => 'Usuario obtenido correctamente.',
            'data' => [
                'id' => 2,
                'name' => 'User Demo',
                'username' => 'userdemo',
                'email' => 'user@corex.test',
                'role' => 'user',
                'status' => 'active',
                'has_completed_onboarding' => false,
                'practice' => null,
                'email_verified_at' => '2026-09-02T00:05:00.000000Z',
                'last_login_at' => '2026-09-02T08:00:00.000000Z',
                'created_at' => '2026-09-02T00:00:00.000000Z',
                'updated_at' => '2026-09-02T08:00:00.000000Z',
            ],
        ], 'Usuario autenticado'), new Example([
            'message' => 'Usuario obtenido correctamente.',
            'data' => [
                'id' => 1,
                'name' => 'Admin Demo',
                'username' => 'admindemo',
                'email' => 'admin@corex.test',
                'role' => 'admin',
                'status' => 'active',
                'has_completed_onboarding' => false,
                'practice' => null,
                'email_verified_at' => '2026-09-02T00:05:00.000000Z',
                'last_login_at' => '2026-09-02T08:00:00.000000Z',
                'created_at' => '2026-09-02T00:00:00.000000Z',
                'updated_at' => '2026-09-02T08:00:00.000000Z',
            ],
        ], 'Administrador')]
    )]
    #[ScrambleResponse(
        status: 401,
        description: 'El token no fue enviado o ya no es válido.',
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
        description: 'Cuenta desactivada o correo sin confirmar.',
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
    public function me(Request $request): JsonResponse
    {
        return (new UserResource($request->user()))
            ->additional([
                'message' => 'Usuario obtenido correctamente.',
            ])
            ->response();
    }
}
