<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserPatternRequest;
use App\Http\Resources\PatternProgressResource;
use App\Http\Resources\PatternResource;
use App\Models\Pattern;
use App\Services\Patterns\PatternCatalogSummary;
use App\Services\Patterns\PatternProgress;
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
    private const WEEK_DAYS = 7;

    #[Endpoint(
        title: 'Listar patrones',
        description: 'Patrones con sus problemas y el estado FSRS del usuario. `meta.summary` resume el catálogo del objetivo pedido en `track` y `max_tier` (o todo el catálogo sin ellos), sin depender de los demás filtros, y su `due_this_week` excluye los vencidos.'
    )]
    #[QueryParameter('pattern_name', 'Filtra por nombre (coincidencia parcial, insensible a mayúsculas).', required: false, example: 'binary')]
    #[QueryParameter('tier', 'Filtra por tier (1 a 5).', required: false, example: 1)]
    #[QueryParameter('track', 'Muestra los patrones de un objetivo: `interview` (también para quien mejora su lógica) o `competitive`, más los de ambos y los que el usuario ya practicó.', required: false, example: 'competitive')]
    #[QueryParameter('max_tier', 'Junto con `track`: hasta qué tier llega la meta del objetivo (1 a 5). Los patrones que el usuario ya practicó se muestran aunque estén por encima.', required: false, type: 'int', example: 3)]
    #[QueryParameter('review', 'Filtra por repaso: `overdue` (vencidos), `week` (vencen en los próximos 7 días) o `unpracticed` (sin practicar).', required: false, example: 'overdue')]
    #[QueryParameter('order', 'Orden: `catalog` (tier y orden del catálogo, por defecto) o `next_review` (próximo repaso primero; los no practicados al final).', required: false, example: 'next_review')]
    #[QueryParameter('per_page', 'Patrones por página (1 a 100, 20 por defecto).', required: false, type: 'int', example: 20)]
    #[QueryParameter('page', 'Número de página.', required: false, type: 'int', example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Patrones con problemas, progreso y resumen del catálogo.',
        examples: [new Example([
            'data' => [[
                'id' => 1,
                'pattern_name' => 'HashMap / HashSet',
                'slug' => 'hashmap-hashset',
                'tier' => 1,
                'track' => 'both',
                'description' => 'Guardar datos para encontrarlos al instante...',
                'sort_order' => 0,
                'problems_per_pattern' => 5,
                'problems' => [['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'platform' => 'leetcode', 'description' => null, 'difficulty' => 'easy', 'rating' => null, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
                'state' => ['id' => 7, 'pattern_id' => 1, 'state' => 'review', 'stability' => 12.4, 'difficulty' => 6.7, 'step' => null, 'last_review' => '2026-09-08T10:00:00.000000Z', 'next_review_due' => '2026-09-20T10:00:00.000000Z', 'retrievability' => 1.0, 'retention' => 0.93, 'strength' => 'growing', 'created_at' => '2026-09-02T18:30:00.000000Z', 'updated_at' => '2026-09-08T10:00:00.000000Z'],
                'created_at' => '2026-09-01T10:00:00.000000Z',
                'updated_at' => '2026-09-01T10:00:00.000000Z',
            ]],
            'links' => ['first' => 'http://127.0.0.1:8000/api/user/patterns?page=1', 'last' => 'http://127.0.0.1:8000/api/user/patterns?page=2', 'prev' => null, 'next' => 'http://127.0.0.1:8000/api/user/patterns?page=2'],
            'meta' => [
                'current_page' => 1,
                'from' => 1,
                'last_page' => 2,
                'links' => [
                    ['url' => null, 'label' => '&laquo; Previous', 'page' => null, 'active' => false],
                    ['url' => 'http://127.0.0.1:8000/api/user/patterns?page=1', 'label' => '1', 'page' => 1, 'active' => true],
                    ['url' => 'http://127.0.0.1:8000/api/user/patterns?page=2', 'label' => '2', 'page' => 2, 'active' => false],
                    ['url' => 'http://127.0.0.1:8000/api/user/patterns?page=2', 'label' => 'Next &raquo;', 'page' => 2, 'active' => false],
                ],
                'path' => 'http://127.0.0.1:8000/api/user/patterns',
                'per_page' => 20,
                'to' => 20,
                'total' => 27,
                'summary' => [
                    'total' => 27,
                    'started' => 14,
                    'unpracticed' => 13,
                    'overdue' => 3,
                    'oldest_overdue_due' => '2026-09-14T10:00:00.000000Z',
                    'due_this_week' => 5,
                    'due_tomorrow' => 2,
                    'average_retention' => 0.89,
                ],
            ],
            'message' => 'Patrones obtenidos correctamente.',
        ], 'Listado')]
    )]
    #[ScrambleResponse(status: 422, description: 'Filtros inválidos.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/validation-error',
        'title' => 'Los datos enviados no son válidos',
        'status' => 422,
        'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
        'errors' => ['review' => ['El filtro de repaso debe ser overdue, week o unpracticed.']],
    ], 'Filtro inválido')])]
    public function index(UserPatternRequest $request, PatternCatalogSummary $summary): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $userId = $request->user()->id;
        $maxTier = isset($filters['max_tier']) ? (int) $filters['max_tier'] : null;
        $now = now();
        $ownStates = fn ($query) => $query->where('user_id', $userId);

        $patterns = Pattern::query()
            ->select('patterns.*')
            ->with(['problems', 'states' => $ownStates])
            ->withCount('problems')
            ->when($filters['pattern_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(patterns.name) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['tier'] ?? null, fn ($query, $tier) => $query->where('patterns.tier', $tier))
            ->when($filters['track'] ?? null, fn ($query, $track) => $query->forTrack($track, $userId, $maxTier))
            ->when($filters['review'] ?? null, fn ($query, $review) => match ($review) {
                'overdue' => $query->whereHas('states', fn ($states) => $ownStates($states)->where('next_review_due', '<', $now)),
                'week' => $query->whereHas('states', fn ($states) => $ownStates($states)->whereBetween('next_review_due', [$now, $now->copy()->addDays(self::WEEK_DAYS)])),
                'unpracticed' => $query->whereDoesntHave('states', $ownStates),
            })
            ->when(($filters['order'] ?? null) === 'next_review', fn ($query) => $query
                ->leftJoin('pattern_states as user_state', fn ($join) => $join
                    ->on('user_state.pattern_id', '=', 'patterns.id')
                    ->where('user_state.user_id', '=', $userId))
                ->orderByRaw('user_state.next_review_due IS NULL')
                ->orderBy('user_state.next_review_due'))
            ->orderBy('patterns.tier')
            ->orderBy('patterns.sort_order')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->appends($request->only(['pattern_name', 'tier', 'track', 'max_tier', 'review', 'order', 'per_page']));

        return PatternResource::collection($patterns)
            ->additional([
                'message' => 'Patrones obtenidos correctamente.',
                'meta' => ['summary' => $summary->for($userId, $now, (string) config('app.display_timezone'), $filters['track'] ?? null, $maxTier)],
            ]);
    }

    #[Endpoint(
        title: 'Ver patrón (catálogo)',
        description: 'Detalle de catálogo: descripción, prerequisitos y problemas recomendados (con link). No incluye el progreso del usuario; para eso está `/progress`.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 'sliding-window')]
    #[ScrambleResponse(status: 200, description: 'Detalle del patrón.', examples: [new Example([
        'message' => 'Patrón obtenido correctamente.',
        'data' => [
            'id' => 3,
            'pattern_name' => 'Sliding Window',
            'slug' => 'sliding-window',
            'tier' => 1,
            'track' => 'both',
            'description' => 'Revisar un tramo continuo de una lista o texto que se va agrandando o achicando...',
            'sort_order' => 2,
            'problems' => [['id' => 31, 'problem_name' => 'Longest Substring Without Repeating Characters', 'slug' => 'longest-substring-without-repeating-characters', 'url' => 'https://leetcode.com/problems/longest-substring-without-repeating-characters/', 'platform' => 'leetcode', 'description' => null, 'difficulty' => 'medium', 'rating' => null, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
            'prerequisites' => [['id' => 2, 'pattern_name' => 'Two Pointers', 'slug' => 'two-pointers', 'tier' => 1, 'track' => 'both', 'description' => 'Recorrer una lista ordenada con dos posiciones...', 'sort_order' => 1, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
            'created_at' => '2026-09-01T10:00:00.000000Z',
            'updated_at' => '2026-09-01T10:00:00.000000Z',
        ],
    ], 'Detalle')])]
    #[ScrambleResponse(status: 404, description: 'Patrón inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El patrón solicitado no existe.',
    ], 'No encontrado')])]
    public function show(Pattern $pattern): JsonResponse
    {
        $pattern->load(['problems', 'prerequisites']);

        return (new PatternResource($pattern))
            ->additional([
                'message' => 'Patrón obtenido correctamente.',
            ])
            ->response();
    }

    #[Endpoint(
        title: 'Ver progreso del patrón',
        description: 'Progreso FSRS del usuario en el patrón: estado, curva de olvido (24 puntos), retención proyectada a 7 días, umbrales de fuerza y estadísticas de intentos. `state`, `curve` y `projection` son null si nunca lo practicó.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 'hashmap-hashset')]
    #[ScrambleResponse(status: 200, description: 'Progreso del patrón.', examples: [
        new Example([
            'message' => 'Progreso del patrón obtenido correctamente.',
            'data' => [
                'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1, 'track' => 'both', 'description' => 'Guardar datos para encontrarlos al instante...', 'sort_order' => 0, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z'],
                'state' => ['id' => 7, 'pattern_id' => 1, 'state' => 'review', 'stability' => 12.4, 'difficulty' => 6.7, 'step' => null, 'last_review' => '2026-09-08T10:00:00.000000Z', 'next_review_due' => '2026-09-20T10:00:00.000000Z', 'retrievability' => 1.0, 'retention' => 0.93, 'strength' => 'growing', 'created_at' => '2026-09-02T18:30:00.000000Z', 'updated_at' => '2026-09-08T10:00:00.000000Z'],
                'curve' => [
                    'desired_retention' => 0.9,
                    'points' => [
                        ['at' => '2026-09-08T10:00:00.000000Z', 'retention' => 1.0],
                        ['at' => '2026-09-20T10:00:00.000000Z', 'retention' => 0.9],
                        ['at' => '2026-10-02T10:00:00.000000Z', 'retention' => 0.83],
                    ],
                ],
                'projection' => ['days' => 7, 'retention' => 0.88],
                'strength_levels' => ['fragile_below' => 7, 'solid_from' => 21],
                'attempts' => [
                    'total' => 14,
                    'by_result' => ['easy_solved' => 3, 'solved' => 7, 'hinted' => 3, 'failed' => 1],
                    'first_at' => '2026-08-02T18:30:00.000000Z',
                    'last_at' => '2026-09-14T21:04:00.000000Z',
                    'last_failed_at' => '2026-09-11T19:10:00.000000Z',
                    'streak_without_failures' => 3,
                ],
            ],
        ], 'Progreso'),
        new Example([
            'message' => 'Progreso del patrón obtenido correctamente.',
            'data' => [
                'pattern' => ['id' => 37, 'pattern_name' => 'Segment Tree', 'slug' => 'segment-tree', 'tier' => 3, 'track' => 'both', 'description' => 'Un árbol que guarda la respuesta de cada tramo de un arreglo...', 'sort_order' => 13, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z'],
                'state' => null,
                'curve' => null,
                'projection' => null,
                'strength_levels' => ['fragile_below' => 7, 'solid_from' => 21],
                'attempts' => [
                    'total' => 0,
                    'by_result' => ['easy_solved' => 0, 'solved' => 0, 'hinted' => 0, 'failed' => 0],
                    'first_at' => null,
                    'last_at' => null,
                    'last_failed_at' => null,
                    'streak_without_failures' => 0,
                ],
            ],
        ], 'Sin practicar'),
    ])]
    #[ScrambleResponse(status: 404, description: 'Patrón inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El patrón solicitado no existe.',
    ], 'No encontrado')])]
    public function progress(Request $request, Pattern $pattern, PatternProgress $progress): JsonResponse
    {
        return (new PatternProgressResource($progress->for($request->user()->id, $pattern, now())))
            ->additional(['message' => 'Progreso del patrón obtenido correctamente.'])
            ->response();
    }
}
