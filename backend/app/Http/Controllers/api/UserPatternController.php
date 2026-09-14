<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserPatternRequest;
use App\Http\Resources\PatternResource;
use App\Http\Resources\PatternStateResource;
use App\Models\Pattern;
use App\Models\PatternState;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

#[Group('Patterns', 'Catálogo de patrones para el usuario, con sus problemas recomendados y su progreso.')]
class UserPatternController extends Controller
{
    private const NOT_FOUND_TYPE = 'https://corex.app/problems/not-found';

    #[Endpoint(
        title: 'Listar patrones',
        description: 'Todos los patrones con sus problemas recomendados y el estado FSRS del usuario por patrón.'
    )]
    #[QueryParameter('pattern_name', 'Filtra por nombre (coincidencia parcial, insensible a mayúsculas).', required: false, example: 'binary')]
    #[QueryParameter('tier', 'Filtra por tier (1, 2 o 3).', required: false, example: 1)]
    #[QueryParameter('page', 'Número de página.', required: false, example: 1)]
    #[QueryParameter('per_page', 'Patrones por página (1-100). Por defecto 20.', required: false, example: 100)]
    #[ScrambleResponse(
        status: 200,
        description: 'Patrones con problemas y progreso.',
        examples: [new Example([
            'data' => [[
                'id' => 1,
                'pattern_name' => 'HashMap / HashSet',
                'slug' => 'hashmap-hashset',
                'tier' => 1,
                'problems' => [['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => 'easy']],
                'state' => ['state' => 'review', 'stability' => 12.4, 'next_review_due' => '2026-09-20T10:00:00.000000Z'],
            ]],
            'message' => 'Patrones obtenidos correctamente.',
        ], 'Listado')]
    )]
    public function index(UserPatternRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $patterns = Pattern::query()
            ->with(['problems', 'states' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->withCount('problems')
            ->when($filters['pattern_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['tier'] ?? null, fn ($query, $tier) => $query->where('tier', $tier))
            ->orderBy('tier')
            ->orderBy('sort_order')
            ->paginate($filters['per_page'] ?? 20)
            ->appends($request->only(['pattern_name', 'tier', 'per_page']));

        return PatternResource::collection($patterns)
            ->additional(['message' => 'Patrones obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Listar patrones por tier',
        description: 'Los patrones agrupados por tier, con sus problemas y el progreso del usuario.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Patrones agrupados por tier.',
        examples: [new Example([
            'message' => 'Patrones por tier obtenidos correctamente.',
            'data' => [
                ['tier' => 1, 'patterns' => [['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'tier' => 1]]],
                ['tier' => 2, 'patterns' => [['id' => 8, 'pattern_name' => 'Stack / Monotonic Stack', 'tier' => 2]]],
            ],
        ], 'Por tier')]
    )]
    public function byTier(Request $request): JsonResponse
    {
        $patterns = Pattern::query()
            ->with(['problems', 'states' => fn ($query) => $query->where('user_id', $request->user()->id)])
            ->orderBy('tier')
            ->orderBy('sort_order')
            ->get();

        $grouped = $patterns->groupBy('tier')
            ->map(fn ($group, $tier) => [
                'tier' => (int) $tier,
                'patterns' => PatternResource::collection($group),
            ])
            ->values();

        return response()->json([
            'message' => 'Patrones por tier obtenidos correctamente.',
            'data' => $grouped,
        ]);
    }

    #[Endpoint(
        title: 'Ver patrón (catálogo)',
        description: 'Detalle de catálogo: descripción, prerequisitos y problemas recomendados (con link).'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'hashmap-hashset')]
    #[ScrambleResponse(status: 200, description: 'Detalle del patrón.', examples: [new Example([
        'message' => 'Patrón obtenido correctamente.',
        'data' => [
            'id' => 1,
            'pattern_name' => 'HashMap / HashSet',
            'description' => 'Guardar datos para encontrarlos al instante...',
            'prerequisites' => [],
            'problems' => [['id' => 1, 'problem_name' => 'Two Sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => 'easy']],
        ],
    ], 'Detalle')])]
    #[ScrambleResponse(status: 404, description: 'Patrón inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El patrón solicitado no existe.',
    ], 'No encontrado')])]
    public function show(string $pattern): JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            return $this->problem('El patrón solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $model->load(['problems', 'prerequisites']);

        return response()->json([
            'message' => 'Patrón obtenido correctamente.',
            'data' => new PatternResource($model),
        ]);
    }

    #[Endpoint(
        title: 'Ver progreso del patrón',
        description: 'Métricas FSRS del usuario para este patrón (su próxima review). Es null si nunca lo ha practicado.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'hashmap-hashset')]
    #[ScrambleResponse(status: 200, description: 'Progreso del patrón.', examples: [new Example([
        'message' => 'Progreso del patrón obtenido correctamente.',
        'data' => [
            'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1],
            'state' => ['id' => 7, 'pattern_id' => 1, 'state' => 'review', 'stability' => 12.4, 'difficulty' => 6.7, 'next_review_due' => '2026-09-20T10:00:00.000000Z', 'retrievability' => 0.94],
        ],
    ], 'Progreso')])]
    #[ScrambleResponse(status: 404, description: 'Patrón inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El patrón solicitado no existe.',
    ], 'No encontrado')])]
    public function progress(Request $request, string $pattern): JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            return $this->problem('El patrón solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $state = PatternState::where('user_id', $request->user()->id)
            ->where('pattern_id', $model->id)
            ->first();

        return response()->json([
            'message' => 'Progreso del patrón obtenido correctamente.',
            'data' => [
                'pattern' => new PatternResource($model),
                'state' => $state ? new PatternStateResource($state) : null,
            ],
        ]);
    }

    /**
     * Resolve a pattern by its numeric id or its slug.
     */
    private function resolvePattern(string $key): ?Pattern
    {
        return is_numeric($key)
            ? Pattern::find($key)
            : Pattern::where('slug', $key)->first();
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
