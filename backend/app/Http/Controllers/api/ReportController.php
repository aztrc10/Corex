<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\StoreReportRequest;
use App\Http\Requests\Report\UserReportRequest;
use App\Http\Resources\PatternStateResource;
use App\Http\Resources\ReportResource;
use App\Models\Report;
use App\Services\Review\RecordReview;
use Carbon\CarbonImmutable;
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
use Illuminate\Http\Response;

#[Group('Reports', 'Reporte de intentos. Cada reporte recalcula la memoria del patrón vía FSRS.')]
class ReportController extends Controller
{
    #[Endpoint(
        title: 'Listar mis reports',
        description: 'Historial de intentos del usuario autenticado, con filtros por fecha, patrón y resultado, ordenable y paginado.'
    )]
    #[QueryParameter('from', 'Día inicial (inclusive) sobre created_at, en la zona horaria de la app; una fecha y hora cuenta por su día.', required: false, example: '2026-09-01')]
    #[QueryParameter('to', 'Día final (inclusive) sobre created_at, en la zona horaria de la app; una fecha y hora cuenta por su día.', required: false, example: '2026-09-30')]
    #[QueryParameter('order', 'Orden por creación: latest (default) u oldest.', required: false, example: 'latest')]
    #[QueryParameter('pattern_id', 'Filtra por patrón.', required: false, example: 1)]
    #[QueryParameter('result', 'Filtra por resultado.', required: false, example: 'solved')]
    #[QueryParameter('page', 'Número de página.', required: false, type: 'int', example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Historial paginado de reports.',
        examples: [new Example([
            'data' => [[
                'id' => 10,
                'result' => 'solved',
                'review_duration' => 45000,
                'created_at' => '2026-09-08T00:00:00.000000Z',
                'problem' => ['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => 'easy', 'platform' => 'leetcode', 'source' => 'catalog'],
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
        $user = $request->user();
        $filters = $request->validated();
        $order = ($filters['order'] ?? 'latest') === 'oldest' ? 'asc' : 'desc';
        $timezone = (string) config('app.display_timezone');

        $reports = Report::query()
            ->whereBelongsTo($user)
            ->with(['problem', 'externalProblem', 'pattern', 'currentPatternState' => fn ($query) => $query->whereBelongsTo($user)])
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $this->localDayStart($from, $timezone)->utc()))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<', $this->localDayStart($to, $timezone)->addDay()->utc()))
            ->when($filters['pattern_id'] ?? null, fn ($query, $patternId) => $query->where('pattern_id', $patternId))
            ->when($filters['result'] ?? null, fn ($query, $result) => $query->where('result', $result))
            ->orderBy('created_at', $order)
            ->orderBy('id', $order)
            ->paginate(20)
            ->appends($request->only(['from', 'to', 'order', 'pattern_id', 'result']));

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
            'problem' => ['id' => 1, 'problem_name' => 'Two Sum', 'slug' => 'two-sum', 'url' => 'https://leetcode.com/problems/two-sum/', 'difficulty' => 'easy', 'platform' => 'leetcode', 'source' => 'catalog'],
            'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1],
            'pattern_state' => ['state' => 'review', 'stability' => 12.4, 'difficulty' => 6.7, 'retrievability' => 0.94, 'retention' => 0.9, 'strength' => 'growing', 'next_review_due' => '2026-09-20T10:00:00.000000Z', 'last_review' => '2026-09-06T10:00:00.000000Z'],
        ],
    ], 'Detalle')])]
    #[ScrambleResponse(status: 404, description: 'Report inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El report solicitado no existe.',
    ], 'No encontrado')])]
    public function show(Request $request, Report $report): JsonResponse
    {
        $report->load(['problem', 'externalProblem', 'pattern', 'currentPatternState' => fn ($query) => $query->whereBelongsTo($request->user())]);

        return (new ReportResource($report))
            ->additional(['message' => 'Report obtenido correctamente.'])
            ->response();
    }

    #[Endpoint(
        title: 'Reportar un intento',
        description: 'Registra el intento del usuario sobre un problema y actualiza el estado FSRS del patrón. Devuelve el estado de memoria con su próxima fecha de repaso. El problema se indica de una de dos formas: `problem_id` (del catálogo) o, si no está en el catálogo, `problem_url` (LeetCode, Codeforces, AtCoder o CSES) y/o `problem_title`. Un link que ya está en el catálogo cuenta como ese problema. Los links de fuera del catálogo que reportan varios usuarios se proponen al admin como candidatos.'
    )]
    #[BodyParameter('problem_id', 'ID del problema del catálogo. Obligatorio si no se envía `problem_url` ni `problem_title`; no se combina con ellos.', required: false, example: 1)]
    #[BodyParameter('problem_url', 'Link al problema fuera del catálogo; solo LeetCode, Codeforces, AtCoder o CSES.', required: false, example: 'https://codeforces.com/problemset/problem/1850/A')]
    #[BodyParameter('problem_title', 'Nombre del problema fuera del catálogo (máximo 150 caracteres). Basta solo con él si el problema no tiene link reconocido.', required: false, example: 'To My Critics')]
    #[BodyParameter('pattern_id', 'ID del patrón bajo el que se practicó (un problema del catálogo debe pertenecer a él).', required: true, example: 1)]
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
        description: 'Datos inválidos (par problema/patrón incorrecto, link no reconocido, resultado inválido, etc.).',
        mediaType: 'application/problem+json',
        examples: [
            new Example([
                'type' => 'https://corex.app/problems/validation-error',
                'title' => 'Los datos enviados no son válidos',
                'status' => 422,
                'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
                'errors' => ['problem_id' => ['El problema no pertenece a ese patrón.']],
            ], 'Error de validación'),
            new Example([
                'type' => 'https://corex.app/problems/validation-error',
                'title' => 'Los datos enviados no son válidos',
                'status' => 422,
                'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
                'errors' => ['problem_url' => ['Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.']],
            ], 'Link no reconocido'),
        ]
    )]
    #[ScrambleResponse(
        status: 409,
        description: 'Otro reporte sobre el mismo patrón sigue en proceso; no se guardó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/request-in-progress',
            'title' => 'Solicitud en curso',
            'status' => 409,
            'detail' => 'Otra solicitud sobre este recurso sigue en proceso. Inténtalo de nuevo en unos segundos.',
        ], 'Reporte en curso')]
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
    public function store(StoreReportRequest $request, RecordReview $recordReview): JsonResponse
    {
        $outcome = $recordReview->handle($request->user(), $request->reportedProblem(), $request->attempt());

        return (new PatternStateResource($outcome->state))
            ->additional([
                'message' => $outcome->feedback->message,
                'meta' => [
                    'schedule_advanced' => $outcome->feedback->scheduleAdvanced,
                    /** @var 'building'|'fragile'|'growing'|'solid' */
                    'strength' => $outcome->feedback->strength,
                    'cooldown_active' => $outcome->cooldownActive,
                    'cooldown_remaining_hours' => $outcome->cooldownRemainingHours,
                    'retention_on_arrival' => $outcome->retentionOnArrival,
                    'next_review_due' => $outcome->state->next_review_due,
                ],
            ])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    private function localDayStart(string $date, string $timezone): CarbonImmutable
    {
        return CarbonImmutable::parse($date, $timezone)->timezone($timezone)->startOfDay();
    }
}
