<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProblemResource;
use App\Models\Problem;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;

#[Group('Problems', 'Detalle de problemas del catálogo para el usuario.')]
class ProblemController extends Controller
{
    private const NOT_FOUND_TYPE = 'https://corex.app/problems/not-found';

    #[Endpoint(
        title: 'Ver problema',
        description: 'Detalle del problema: link, dificultad, descripción, sus patrones y los prerequisitos de esos patrones.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', example: 'two-sum')]
    #[ScrambleResponse(status: 200, description: 'Detalle del problema.', examples: [new Example([
        'message' => 'Problema obtenido correctamente.',
        'data' => [
            'id' => 1,
            'problem_name' => 'Two Sum',
            'slug' => 'two-sum',
            'url' => 'https://leetcode.com/problems/two-sum/',
            'description' => 'Dado un arreglo, encuentra dos números que sumen el objetivo.',
            'difficulty' => 'easy',
            'patterns' => [[
                'id' => 1,
                'pattern_name' => 'HashMap / HashSet',
                'tier' => 1,
                'prerequisites' => [],
            ]],
        ],
    ], 'Detalle')])]
    #[ScrambleResponse(status: 404, description: 'Problema inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El problema solicitado no existe.',
    ], 'No encontrado')])]
    public function show(string $problem): JsonResponse
    {
        $model = $this->resolveProblem($problem);

        if (! $model) {
            return $this->problem('El problema solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $model->load(['patterns.prerequisites']);

        return response()->json([
            'message' => 'Problema obtenido correctamente.',
            'data' => new ProblemResource($model),
        ]);
    }

    /**
     * Resolve a problem by its numeric id or its slug.
     */
    private function resolveProblem(string $key): ?Problem
    {
        return is_numeric($key)
            ? Problem::find($key)
            : Problem::where('slug', $key)->first();
    }

    /**
     * Build a standardized error response in application/problem+json.
     */
    private function problem(string $detail, int $status, string $type): JsonResponse
    {
        return response()->json([
            'type' => $type,
            'title' => $status === 404 ? 'Recurso no encontrado' : 'Error',
            'status' => $status,
            'detail' => $detail,
        ], $status, ['Content-Type' => 'application/problem+json']);
    }
}
