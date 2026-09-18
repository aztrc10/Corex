<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserPatternRequest;
use App\Http\Resources\PatternResource;
use App\Http\Resources\PatternStateResource;
use App\Models\Pattern;
use App\Models\PatternState;
use App\Models\Report;
use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\Retrievability;
use Carbon\CarbonInterface;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Group('Patterns', 'Catálogo de patrones para el usuario, con sus problemas recomendados y su progreso.')]
class UserPatternController extends Controller
{
    private const NOT_FOUND_TYPE = 'https://corex.app/problems/not-found';

    private const WEEK_DAYS = 7;

    private const CURVE_SAMPLES = 24;

    private const RESULTS = ['easy_solved', 'solved', 'hinted', 'failed'];

    #[Endpoint(
        title: 'Listar patrones',
        description: 'Patrones con sus problemas recomendados y el estado FSRS del usuario (con su retención actual y su fuerza). Se puede filtrar por nombre, tier y situación de repaso, y ordenar por próximo repaso. `meta.summary` resume todo el catálogo del usuario y no depende de los filtros.'
    )]
    #[QueryParameter('pattern_name', 'Filtra por nombre (coincidencia parcial, insensible a mayúsculas).', required: false, example: 'binary')]
    #[QueryParameter('tier', 'Filtra por tier (1, 2 o 3).', required: false, example: 1)]
    #[QueryParameter('review', 'Filtra por repaso: `overdue` (vencidos), `week` (vencen en los próximos 7 días) o `unpracticed` (sin practicar).', required: false, example: 'overdue')]
    #[QueryParameter('order', 'Orden: `catalog` (tier y orden del catálogo, por defecto) o `next_review` (próximo repaso primero; los no practicados al final).', required: false, example: 'next_review')]
    #[QueryParameter('page', 'Número de página.', required: false, example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Patrones con problemas, progreso y resumen del catálogo.',
        examples: [new Example([
            'data' => [[
                'id' => 1,
                'pattern_name' => 'HashMap / HashSet',
                'slug' => 'hashmap-hashset',
                'tier' => 1,
                'description' => 'Guardar datos para encontrarlos al instante...',
                'sort_order' => 1,
                'problems_per_pattern' => 5,
                'problems' => [['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'description' => null, 'difficulty' => 'easy', 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
                'state' => ['id' => 7, 'pattern_id' => 1, 'state' => 'review', 'stability' => 12.4, 'difficulty' => 6.7, 'step' => null, 'last_review' => '2026-09-08T10:00:00.000000Z', 'next_review_due' => '2026-09-20T10:00:00.000000Z', 'retrievability' => 1.0, 'retention' => 0.93, 'strength' => 'growing', 'created_at' => '2026-09-02T18:30:00.000000Z', 'updated_at' => '2026-09-08T10:00:00.000000Z'],
                'created_at' => '2026-09-01T10:00:00.000000Z',
                'updated_at' => '2026-09-01T10:00:00.000000Z',
            ]],
            'links' => ['first' => 'http://127.0.0.1:8000/api/user/patterns?page=1', 'last' => 'http://127.0.0.1:8000/api/user/patterns?page=2', 'prev' => null, 'next' => 'http://127.0.0.1:8000/api/user/patterns?page=2'],
            'meta' => [
                'current_page' => 1,
                'from' => 1,
                'last_page' => 2,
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
    public function index(UserPatternRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $userId = $request->user()->id;
        $now = now();
        $ownStates = fn ($query) => $query->where('user_id', $userId);

        $patterns = Pattern::query()
            ->select('patterns.*')
            ->with(['problems', 'states' => $ownStates])
            ->withCount('problems')
            ->when($filters['pattern_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(patterns.name) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['tier'] ?? null, fn ($query, $tier) => $query->where('patterns.tier', $tier))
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
            ->paginate(20)
            ->appends($request->only(['pattern_name', 'tier', 'review', 'order']));

        return PatternResource::collection($patterns)
            ->additional([
                'message' => 'Patrones obtenidos correctamente.',
                'meta' => ['summary' => $this->catalogSummary($userId, $now)],
            ]);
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
        description: 'Detalle de catálogo: descripción, prerequisitos y problemas recomendados (con link). No incluye el progreso del usuario; para eso está `/progress`.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'hashmap-hashset')]
    #[ScrambleResponse(status: 200, description: 'Detalle del patrón.', examples: [new Example([
        'message' => 'Patrón obtenido correctamente.',
        'data' => [
            'id' => 1,
            'pattern_name' => 'HashMap / HashSet',
            'slug' => 'hashmap-hashset',
            'tier' => 1,
            'description' => 'Guardar datos para encontrarlos al instante...',
            'sort_order' => 1,
            'problems' => [['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'description' => null, 'difficulty' => 'easy', 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
            'prerequisites' => [['id' => 3, 'pattern_name' => 'Arrays', 'slug' => 'arrays', 'tier' => 1, 'description' => null, 'sort_order' => 0, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
            'created_at' => '2026-09-01T10:00:00.000000Z',
            'updated_at' => '2026-09-01T10:00:00.000000Z',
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
        description: 'Métricas FSRS del usuario para este patrón: estado con retención actual y fuerza, curva de olvido hasta el doble del intervalo programado, retención proyectada a 7 días, umbrales de fuerza y estadísticas de sus intentos. `state`, `curve` y `projection` son null si nunca lo ha practicado.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'hashmap-hashset')]
    #[ScrambleResponse(status: 200, description: 'Progreso del patrón.', examples: [
        new Example([
            'message' => 'Progreso del patrón obtenido correctamente.',
            'data' => [
                'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1, 'description' => 'Guardar datos para encontrarlos al instante...', 'sort_order' => 1, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z'],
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
                'pattern' => ['id' => 9, 'pattern_name' => 'Segment Tree', 'slug' => 'segment-tree', 'tier' => 3, 'description' => null, 'sort_order' => 4, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z'],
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
    public function progress(Request $request, string $pattern): JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            return $this->problem('El patrón solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $userId = $request->user()->id;
        $now = now();
        $state = PatternState::where('user_id', $userId)
            ->where('pattern_id', $model->id)
            ->first();

        return response()->json([
            'message' => 'Progreso del patrón obtenido correctamente.',
            'data' => [
                'pattern' => new PatternResource($model),
                'state' => $state ? new PatternStateResource($state) : null,
                'curve' => $state ? $this->curveFor($state, $now) : null,
                'projection' => $state ? $this->projectionFor($state, $now) : null,
                'strength_levels' => [
                    'fragile_below' => PatternStrength::FRAGILE_THRESHOLD_DAYS,
                    'solid_from' => PatternStrength::SOLID_THRESHOLD_DAYS,
                ],
                'attempts' => $this->attemptStats($userId, $model->id),
            ],
        ]);
    }

    /**
     * Review counts over the user's whole catalog, independent of the list filters.
     *
     * @return array{total: int, started: int, unpracticed: int, overdue: int, oldest_overdue_due: string|null, due_this_week: int, due_tomorrow: int, average_retention: float|null}
     */
    private function catalogSummary(int $userId, CarbonInterface $now): array
    {
        $timezone = (string) config('app.display_timezone');
        $weekAhead = $now->copy()->addDays(self::WEEK_DAYS);
        $tomorrow = $now->copy()->timezone($timezone)->addDay()->toDateString();

        $total = Pattern::count();
        $states = PatternState::where('user_id', $userId)->get();

        $overdue = $states
            ->filter(fn (PatternState $state): bool => $state->next_review_due !== null && $state->next_review_due->lt($now))
            ->sortBy('next_review_due');

        $retentions = $states
            ->map(fn (PatternState $state): ?float => Retrievability::at($state->stability, $state->last_review, $now))
            ->filter(fn (?float $retention): bool => $retention !== null);

        return [
            'total' => $total,
            'started' => $states->count(),
            'unpracticed' => max(0, $total - $states->count()),
            'overdue' => $overdue->count(),
            'oldest_overdue_due' => $overdue->first()?->next_review_due->toJSON(),
            'due_this_week' => $states
                ->filter(fn (PatternState $state): bool => $state->next_review_due !== null
                    && $state->next_review_due->gte($now)
                    && $state->next_review_due->lte($weekAhead))
                ->count(),
            'due_tomorrow' => $states
                ->filter(fn (PatternState $state): bool => $state->next_review_due?->copy()->timezone($timezone)->toDateString() === $tomorrow)
                ->count(),
            'average_retention' => $retentions->isEmpty() ? null : round((float) $retentions->avg(), 4),
        ];
    }

    /**
     * Forgetting curve from the last review to twice the scheduled interval (or a bit past today, if later).
     *
     * @return array{desired_retention: float, points: list<array{at: string, retention: float}>}|null
     */
    private function curveFor(PatternState $state, CarbonInterface $now): ?array
    {
        if ($state->stability === null || $state->stability <= 0 || $state->last_review === null) {
            return null;
        }

        $intervalSeconds = $state->next_review_due
            ? max(0.0, $state->last_review->diffInSeconds($state->next_review_due))
            : 0.0;
        $elapsedSeconds = max(0.0, $state->last_review->diffInSeconds($now));
        $spanSeconds = max(2 * $intervalSeconds, 1.2 * $elapsedSeconds, 86400.0);

        return [
            'desired_retention' => Retrievability::DESIRED_RETENTION,
            'points' => Retrievability::curve(
                $state->stability,
                $state->last_review,
                $state->last_review->copy()->addSeconds((int) round($spanSeconds)),
                self::CURVE_SAMPLES,
            ),
        ];
    }

    /**
     * Retention the pattern will have in a week if it is not reviewed before.
     *
     * @return array{days: int, retention: float}|null
     */
    private function projectionFor(PatternState $state, CarbonInterface $now): ?array
    {
        $retention = Retrievability::at($state->stability, $state->last_review, $now->copy()->addDays(self::WEEK_DAYS));

        return $retention === null ? null : ['days' => self::WEEK_DAYS, 'retention' => $retention];
    }

    /**
     * Counts and milestones of the user's attempts on one pattern.
     *
     * @return array{total: int, by_result: array<string, int>, first_at: string|null, last_at: string|null, last_failed_at: string|null, streak_without_failures: int}
     */
    private function attemptStats(int $userId, int $patternId): array
    {
        $reports = fn () => Report::where('user_id', $userId)->where('pattern_id', $patternId);

        $counts = $reports()
            ->selectRaw('result, COUNT(*) as aggregate')
            ->groupBy('result')
            ->pluck('aggregate', 'result');

        $byResult = [];
        foreach (self::RESULTS as $result) {
            $byResult[$result] = (int) ($counts[$result] ?? 0);
        }

        $total = array_sum($byResult);
        $lastFailedAt = $reports()->where('result', 'failed')->max('created_at');

        return [
            'total' => $total,
            'by_result' => $byResult,
            'first_at' => $this->toJson($reports()->min('created_at')),
            'last_at' => $this->toJson($reports()->max('created_at')),
            'last_failed_at' => $this->toJson($lastFailedAt),
            'streak_without_failures' => $lastFailedAt === null
                ? $total
                : $reports()->where('created_at', '>', $lastFailedAt)->count(),
        ];
    }

    private function toJson(mixed $timestamp): ?string
    {
        return $timestamp === null ? null : Carbon::parse($timestamp)->toJSON();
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
