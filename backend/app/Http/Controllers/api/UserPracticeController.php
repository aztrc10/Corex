<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdatePracticeRequest;
use App\Http\Resources\UserResource;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;

#[Group('Práctica', 'Perfil de práctica: para qué practica el usuario, su nivel, sus jueces y los patrones que ya domina.')]
class UserPracticeController extends Controller
{
    #[Endpoint(
        title: 'Guardar el perfil de práctica',
        description: 'Reemplaza el perfil completo. La app lo usa para mostrar los patrones de su objetivo y sugerir problemas de sus jueces y su nivel; no cambia la memoria FSRS.'
    )]
    #[BodyParameter('goal', 'Para qué practica: interview, competitive o both.', required: true, example: 'competitive')]
    #[BodyParameter('level', 'Su nivel: beginner, intermediate o advanced.', required: true, example: 'advanced')]
    #[BodyParameter('platforms', 'Jueces en los que practica: leetcode, codeforces, atcoder o cses (al menos uno).', required: true, example: ['codeforces', 'cses'])]
    #[BodyParameter('ratings', 'Rating opcional en los jueces que califican sus problemas (codeforces, atcoder), de 0 a 4000.', required: false, example: ['codeforces' => 1700])]
    #[BodyParameter('known_pattern_ids', 'Patrones que ya domina, para comprobarlos poco a poco (máximo 100).', required: false, example: [1, 2, 6])]
    #[ScrambleResponse(status: 200, description: 'Perfil guardado.', examples: [new Example([
        'message' => 'Perfil de práctica guardado.',
        'data' => [
            'id' => 2,
            'name' => 'User Demo',
            'username' => 'userdemo',
            'email' => 'user@corex.test',
            'role' => 'user',
            'status' => 'active',
            'has_completed_onboarding' => false,
            'practice' => [
                'goal' => 'competitive',
                'level' => 'advanced',
                'platforms' => ['codeforces', 'cses'],
                'ratings' => ['codeforces' => 1700],
                'known_pattern_ids' => [1, 2, 6],
            ],
            'email_verified_at' => '2026-09-24T03:05:00.000000Z',
            'last_login_at' => '2026-09-24T03:10:00.000000Z',
            'created_at' => '2026-09-24T03:00:00.000000Z',
            'updated_at' => '2026-09-24T03:12:00.000000Z',
        ],
    ], 'Guardado')])]
    #[ScrambleResponse(status: 422, description: 'Perfil inválido.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/validation-error',
        'title' => 'Los datos enviados no son válidos',
        'status' => 422,
        'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
        'errors' => ['platforms' => ['Elige al menos un juez en el que practicas.']],
    ], 'Sin jueces')])]
    public function update(UpdatePracticeRequest $request): JsonResponse
    {
        $user = $request->user();

        // Assigned directly, never mass-assigned, like the onboarding flag.
        $user->practice = $request->practice();
        $user->save();

        return response()->json([
            'message' => 'Perfil de práctica guardado.',
            'data' => new UserResource($user),
        ]);
    }
}
