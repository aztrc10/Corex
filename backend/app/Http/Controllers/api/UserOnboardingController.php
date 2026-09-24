<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Onboarding', 'Tutorial de bienvenida: se muestra una sola vez, en el primer inicio de sesión.')]
class UserOnboardingController extends Controller
{
    #[Endpoint(
        title: 'Marcar el tutorial como visto',
        description: 'Marca el tutorial de bienvenida como completado para el usuario autenticado, de modo que no vuelva a mostrarse. Terminar el recorrido y saltarlo llevan al mismo estado, así que ambos usan este endpoint. Es idempotente: repetirlo no cambia nada ni falla.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Tutorial marcado como visto.',
        examples: [new Example([
            'message' => 'Tutorial marcado como visto.',
            'data' => [
                'id' => 1,
                'name' => 'Azael',
                'username' => 'azael',
                'email' => 'azael@corex.app',
                'role' => 'user',
                'status' => 'active',
                'has_completed_onboarding' => true,
                'email_verified_at' => null,
                'last_login_at' => '2026-09-24T03:10:00.000000Z',
                'created_at' => '2026-09-24T03:00:00.000000Z',
                'updated_at' => '2026-09-24T03:10:00.000000Z',
            ],
        ], 'Completado')]
    )]
    public function complete(Request $request): JsonResponse
    {
        $user = $request->user();

        // Assigned directly, never mass-assigned: nothing about this flag may come from the body.
        $user->has_completed_onboarding = true;
        $user->save();

        return response()->json([
            'message' => 'Tutorial marcado como visto.',
            'data' => new UserResource($user),
        ]);
    }
}
