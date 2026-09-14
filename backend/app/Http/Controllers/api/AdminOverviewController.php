<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Pattern;
use App\Models\Problem;
use App\Models\User;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Admin · Overview', 'Panel del administrador. Requiere rol admin activo.')]
class AdminOverviewController extends Controller
{
    #[Endpoint(
        title: 'Resumen del administrador',
        description: 'Devuelve los conteos globales del catálogo y de usuarios activos.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Resumen obtenido correctamente.',
        examples: [new Example([
            'message' => 'Resumen del administrador obtenido correctamente.',
            'data' => [
                'active_users' => 3,
                'actual_patterns' => 19,
                'actual_problems' => 19,
            ],
        ], 'Overview del admin')]
    )]
    #[ScrambleResponse(
        status: 403,
        description: 'El usuario no es admin o está inactivo.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/forbidden',
            'title' => 'Acceso denegado',
            'status' => 403,
            'detail' => 'No tienes permisos para acceder a este recurso.',
        ], 'Sin acceso')]
    )]
    public function adminOverview(Request $request): JsonResponse
    {
        $this->authorize('accessAdminOverview', $request->user());

        return response()->json([
            'message' => 'Resumen del administrador obtenido correctamente.',
            'data' => [
                'active_users' => User::where('is_active', true)->count(),
                'actual_patterns' => Pattern::count(),
                'actual_problems' => Problem::count(),
            ],
        ]);
    }
}
