<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserProblemRequest;
use App\Http\Resources\ProblemResource;
use App\Models\Problem;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

#[Group('Problems', 'Detalle de problemas del catálogo para el usuario.')]
class UserProblemController extends Controller
{
    private const NOT_FOUND_TYPE = 'https://corex.app/problems/not-found';

    #[Endpoint(
        title: 'Listar problemas',
        description: 'Catálogo paginado de problemas, con filtros opcionales por título, dificultad y patrón.'
    )]
    #[QueryParameter('problem_name', 'Filtra por título (parcial, insensible a mayúsculas).', required: false, example: 'two')]
    #[QueryParameter('difficulty', 'Filtra por dificultad: easy, medium o hard.', required: false, example: 'easy')]
    #[QueryParameter('pattern', 'Filtra por patrón vinculado (ID o slug).', required: false, example: 'hashmap-hashset')]
    #[QueryParameter('page', 'Número de página.', required: false, example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Catálogo de problemas.',
        examples: [new Example([
            'data' => [[
                'id' => 1,
                'problem_name' => 'Two Sum',
                'slug' => 'two-sum',
                'url' => 'https://leetcode.com/problems/two-sum/',
                'description' => 'Dado un arreglo, encuentra dos números que sumen el objetivo.',
                'difficulty' => 'easy',
                'patterns' => [[
                    'id' => 1,
                    'pattern_name' => 'HashMap / HashSet',
                    'slug' => 'hashmap-hashset',
                    'tier' => 1,
                ]],
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ]],
            'links' => ['first' => '...', 'last' => '...', 'prev' => null, 'next' => null],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 20, 'total' => 1],
            'message' => 'Problemas obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    public function index(UserProblemRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $problems = Problem::query()
            ->with('patterns')
            ->when($filters['problem_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(title) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['difficulty'] ?? null, fn ($query, $difficulty) => $query->where('difficulty', $difficulty))
            ->when($filters['pattern'] ?? null, fn ($query, $pattern) => $query->whereHas(
                'patterns',
                fn ($related) => is_numeric($pattern)
                    ? $related->where('patterns.id', $pattern)
                    : $related->where('patterns.slug', $pattern),
            ))
            ->orderBy('title')
            ->paginate(20)
            ->appends($request->only(['problem_name', 'difficulty', 'pattern']));

        return ProblemResource::collection($problems)
            ->additional(['message' => 'Problemas obtenidos correctamente.']);
    }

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
