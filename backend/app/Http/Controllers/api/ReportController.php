<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\StoreReportRequest;
use App\Http\Requests\Report\UserReportRequest;
use App\Http\Resources\PatternStateResource;
use App\Http\Resources\ReportResource;
use App\Models\PatternState;
use App\Models\Report;
use App\Services\Fsrs\FsrsClient;
use App\Services\Fsrs\FsrsReviewData;
use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\ReviewFeedback;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

#[Group('Reports', 'Reporte de intentos. Cada reporte recalcula la memoria del patrón vía FSRS.')]
class ReportController extends Controller
{
    /**
     * If the next review is already this many hours away, the schedule is frozen: the attempt
     * is still recorded, but FSRS is not recalculated (reviews due sooner run normally).
     */
    private const COOLDOWN_HOURS = 12;

    private const NOT_FOUND_TYPE = 'https://corex.app/problems/not-found';

    #[Endpoint(
        title: 'Listar mis reports',
        description: 'Historial de intentos del usuario autenticado, con filtros por fecha, patrón y resultado, ordenable y paginado.'
    )]
    #[QueryParameter('from', 'Fecha inicial (inclusive) sobre created_at.', required: false, example: '2026-09-01')]
    #[QueryParameter('to', 'Fecha final (inclusive) sobre created_at.', required: false, example: '2026-09-30')]
    #[QueryParameter('order', 'Orden por creación: latest (default) u oldest.', required: false, example: 'latest')]
    #[QueryParameter('pattern_id', 'Filtra por patrón.', required: false, example: 1)]
    #[QueryParameter('result', 'Filtra por resultado.', required: false, example: 'solved')]
    #[QueryParameter('page', 'Número de página.', required: false, example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Historial paginado de reports.',
        examples: [new Example([
            'data' => [[
                'id' => 10,
                'result' => 'solved',
                'review_duration' => 45000,
                'created_at' => '2026-09-08T00:00:00.000000Z',
                'problem' => ['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => 'easy'],
                'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1],
                'pattern_state' => ['state' => 'review', 'stability' => 12.4, 'difficulty' => 6.7, 'retrievability' => 0.94, 'retention' => 0.9, 'strength' => 'growing', 'next_review_due' => '2026-09-20T10:00:00.000000Z', 'last_review' => '2026-09-06T10:00:00.000000Z'],
            ]],
            'links' => ['first' => '...', 'last' => '...', 'prev' => null, 'next' => null],
            'meta' => ['current_page' => 1, 'from' => 1, 'last_page' => 1, 'per_page' => 20, 'to' => 1, 'total' => 1],
            'message' => 'Reports obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    public function index(UserReportRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAnyReport', Report::class);

        $user = $request->user();
        $filters = $request->validated();
        $order = ($filters['order'] ?? 'latest') === 'oldest' ? 'asc' : 'desc';

        $reports = Report::query()
            ->where('user_id', $user->id)
            ->with(['problem', 'pattern'])
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->when($filters['pattern_id'] ?? null, fn ($query, $patternId) => $query->where('pattern_id', $patternId))
            ->when($filters['result'] ?? null, fn ($query, $result) => $query->where('result', $result))
            ->orderBy('created_at', $order)
            ->orderBy('id', $order)
            ->paginate(20)
            ->appends($request->only(['from', 'to', 'order', 'pattern_id', 'result']));

        // Attach the user's current FSRS state for each pattern in the result set.
        $patternIds = $reports->pluck('pattern_id')->unique();
        $states = PatternState::where('user_id', $user->id)
            ->whereIn('pattern_id', $patternIds)
            ->get()
            ->keyBy('pattern_id');

        $reports->getCollection()->each(function (Report $report) use ($states): void {
            $report->setRelation('currentPatternState', $states->get($report->pattern_id));
        });

        return ReportResource::collection($reports)
            ->additional(['message' => 'Reports obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Ver un report',
        description: 'Detalle de un intento del usuario autenticado, con su problema, patrón y el estado FSRS actual del patrón.'
    )]
    #[PathParameter('report', 'ID del report.', example: 10)]
    #[ScrambleResponse(status: 200, description: 'Detalle del report.', examples: [new Example([
        'message' => 'Report obtenido correctamente.',
        'data' => [
            'id' => 10,
            'result' => 'solved',
            'review_duration' => 45000,
            'created_at' => '2026-09-08T00:00:00.000000Z',
            'problem' => ['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => 'easy'],
            'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1],
            'pattern_state' => ['state' => 'review', 'stability' => 12.4, 'difficulty' => 6.7, 'retrievability' => 0.94, 'retention' => 0.9, 'strength' => 'growing', 'next_review_due' => '2026-09-20T10:00:00.000000Z', 'last_review' => '2026-09-06T10:00:00.000000Z'],
        ],
    ], 'Detalle')])]
    #[ScrambleResponse(status: 404, description: 'Report inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El report solicitado no existe.',
    ], 'No encontrado')])]
    public function show(Request $request, string $report): JsonResponse
    {
        $this->authorize('viewReport', Report::class);

        $user = $request->user();

        $model = is_numeric($report)
            ? Report::query()
                ->where('user_id', $user->id)
                ->whereKey($report)
                ->with(['problem', 'pattern'])
                ->first()
            : null;

        if (! $model) {
            return $this->notFound('El report solicitado no existe.');
        }

        $model->setRelation(
            'currentPatternState',
            PatternState::where('user_id', $user->id)
                ->where('pattern_id', $model->pattern_id)
                ->first(),
        );

        return response()->json([
            'message' => 'Report obtenido correctamente.',
            'data' => new ReportResource($model),
        ]);
    }

    #[Endpoint(
        title: 'Reportar un intento',
        description: 'Registra el intento del usuario sobre un problema y actualiza el estado FSRS del patrón. Devuelve el estado de memoria con su próxima fecha de repaso.'
    )]
    #[BodyParameter('problem_id', 'ID del problema intentado.', required: true, example: 1)]
    #[BodyParameter('pattern_id', 'ID del patrón bajo el que se practicó (el problema debe pertenecer a él).', required: true, example: 1)]
    #[BodyParameter('result', 'Resultado: failed, hinted, solved o easy_solved.', required: true, example: 'solved')]
    #[BodyParameter('review_duration', 'Milisegundos que tomó el intento (opcional).', required: false, example: 45000)]
    #[ScrambleResponse(
        status: 201,
        description: 'Reporte registrado y estado del patrón actualizado. El mensaje y meta describen si el repaso avanzó el calendario, qué tan saludable está el patrón, y cómo iba el usuario. Si el patrón ya está agendado a 12h o más, el intento se guarda pero FSRS no se recalcula (cooldown_active).',
        examples: [
            new Example([
                'message' => 'Vas avanzando, pero este patrón todavía está frágil; conviene repasarlo pronto, el 8 de septiembre de 2026.',
                'data' => [
                    'id' => 10,
                    'pattern_id' => 1,
                    'state' => 'review',
                    'stability' => 0.66,
                    'difficulty' => 9.0,
                    'step' => null,
                    'last_review' => '2026-09-07T10:00:00.000000Z',
                    'next_review_due' => '2026-09-08T10:00:00.000000Z',
                    'retrievability' => 1.0,
                    'retention' => 1.0,
                    'strength' => 'fragile',
                ],
                'meta' => [
                    'schedule_advanced' => true,
                    'strength' => 'fragile',
                    'cooldown_active' => false,
                    'cooldown_remaining_hours' => null,
                    'retention_on_arrival' => 0.42,
                    'next_review_due' => '2026-09-08T10:00:00.000000Z',
                ],
            ], 'Reporte registrado'),
            new Example([
                'message' => 'Tu práctica quedó registrada. Repasar de más te ayuda a entender el patrón, pero para mantener la consistencia de tu aprendizaje no adelantamos su calendario: tu próximo repaso sigue siendo el 20 de septiembre de 2026.',
                'data' => [
                    'id' => 10,
                    'pattern_id' => 1,
                    'state' => 'review',
                    'stability' => 4.9,
                    'difficulty' => 6.7,
                    'step' => null,
                    'last_review' => '2026-09-07T10:00:00.000000Z',
                    'next_review_due' => '2026-09-20T10:00:00.000000Z',
                    'retrievability' => 0.95,
                    'retention' => 0.93,
                    'strength' => 'fragile',
                ],
                'meta' => [
                    'schedule_advanced' => false,
                    'strength' => 'growing',
                    'cooldown_active' => true,
                    'cooldown_remaining_hours' => 10,
                    'retention_on_arrival' => null,
                    'next_review_due' => '2026-09-20T10:00:00.000000Z',
                ],
            ], 'En cooldown'),
        ]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'Datos inválidos (par problema/patrón incorrecto, resultado inválido, etc.).',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => ['problem_id' => ['El problema no pertenece a ese patrón.']],
        ], 'Error de validación')]
    )]
    #[ScrambleResponse(
        status: 503,
        description: 'El microservicio FSRS no está disponible; no se guardó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/fsrs-unavailable',
            'title' => 'Servicio no disponible',
            'status' => 503,
            'detail' => 'No pudimos registrar tu reporte en este momento. Inténtalo de nuevo en unos segundos.',
        ], 'FSRS no disponible')]
    )]
    public function store(StoreReportRequest $request, FsrsClient $fsrs): JsonResponse
    {
        $this->authorize('createReport', Report::class);

        $data = $request->validated();
        $user = $request->user();
        $now = now();

        $state = PatternState::where('user_id', $user->id)
            ->where('pattern_id', $data['pattern_id'])
            ->first();

        // Freeze only patterns already scheduled far out; near-due or overdue reviews run normally.
        $hoursUntilDue = $state?->next_review_due
            ? $now->diffInHours($state->next_review_due, false)
            : null;
        $isOnCooldown = $hoursUntilDue !== null && $hoursUntilDue >= self::COOLDOWN_HOURS;

        if ($isOnCooldown) {
            $this->recordReport($data, $user->id);

            $date = $state->next_review_due->copy()->locale('es')->timezone(config('app.display_timezone'))->isoFormat('LL');
            $remainingHours = (int) ceil($hoursUntilDue - self::COOLDOWN_HOURS);

            return response()->json([
                'message' => "Tu práctica quedó registrada. Repasar de más te ayuda a entender el patrón, pero para mantener la consistencia de tu aprendizaje no adelantamos su calendario: tu próximo repaso es el {$date}.",
                'data' => new PatternStateResource($state),
                'meta' => [
                    'schedule_advanced' => false,
                    'strength' => PatternStrength::for($state->state, $state->stability),
                    'cooldown_active' => true,
                    'cooldown_remaining_hours' => $remainingHours,
                    'retention_on_arrival' => null,
                    'next_review_due' => $state->next_review_due,
                ],
            ], 201);
        }

        $previousStability = $state?->stability;

        // Call the microservice BEFORE touching the database: if it fails, nothing is saved.
        $result = $fsrs->review(new FsrsReviewData(
            result: $data['result'],
            reviewedAt: $now,
            reviewDurationMs: $data['review_duration'] ?? null,
            state: $state,
        ));

        $patternState = DB::transaction(function () use ($data, $user, $result) {
            $this->recordReport($data, $user->id);

            return PatternState::updateOrCreate(
                ['user_id' => $user->id, 'pattern_id' => $data['pattern_id']],
                [
                    'state' => $result->state,
                    'step' => $result->step,
                    'stability' => $result->stability,
                    'difficulty' => $result->difficulty,
                    'last_review' => $result->lastReview,
                    'next_review_due' => $result->nextReviewDue,
                    'retrievability' => $result->retrievability,
                ],
            );
        });

        $feedback = ReviewFeedback::for($previousStability, $data['result'], $result, config('app.display_timezone'));

        return response()->json([
            'message' => $feedback->message,
            'data' => new PatternStateResource($patternState),
            'meta' => [
                'schedule_advanced' => $feedback->scheduleAdvanced,
                'strength' => $feedback->strength,
                'cooldown_active' => false,
                'cooldown_remaining_hours' => null,
                'retention_on_arrival' => $result->retrievabilityBefore,
                'next_review_due' => $patternState->next_review_due,
            ],
        ], 201);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function recordReport(array $data, int $userId): void
    {
        Report::create([
            'user_id' => $userId,
            'problem_id' => $data['problem_id'],
            'pattern_id' => $data['pattern_id'],
            'result' => $data['result'],
            'review_duration' => $data['review_duration'] ?? null,
        ]);
    }

    /**
     * A 404 in application/problem+json.
     */
    private function notFound(string $detail): JsonResponse
    {
        return response()->json([
            'type' => self::NOT_FOUND_TYPE,
            'title' => 'Recurso no encontrado',
            'status' => 404,
            'detail' => $detail,
        ], 404, ['Content-Type' => 'application/problem+json']);
    }
}
