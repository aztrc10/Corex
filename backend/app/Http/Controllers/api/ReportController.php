<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\StoreReportRequest;
use App\Http\Resources\PatternStateResource;
use App\Models\PatternState;
use App\Models\Report;
use App\Services\Fsrs\FsrsClient;
use App\Services\Fsrs\FsrsReviewData;
use App\Services\Fsrs\ReviewFeedback;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

#[Group('Reports', 'Reporte de intentos. Cada reporte recalcula la memoria del patrón vía FSRS.')]
class ReportController extends Controller
{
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
        description: 'Reporte registrado y estado del patrón actualizado. El mensaje y meta describen si el repaso avanzó el calendario, qué tan saludable está el patrón, y cómo iba el usuario.',
        examples: [new Example([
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
            ],
            'meta' => [
                'schedule_advanced' => true,
                'strength' => 'fragile',
                'retention_on_arrival' => 0.42,
                'next_review_due' => '2026-09-08T10:00:00.000000Z',
            ],
        ], 'Reporte registrado')]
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
        $data = $request->validated();
        $user = $request->user();
        $now = now();

        $state = PatternState::where('user_id', $user->id)
            ->where('pattern_id', $data['pattern_id'])
            ->first();

        $previousStability = $state?->stability;

        // Call the microservice BEFORE touching the database: if it fails, nothing is saved.
        $result = $fsrs->review(new FsrsReviewData(
            result: $data['result'],
            reviewedAt: $now,
            reviewDurationMs: $data['review_duration'] ?? null,
            state: $state,
        ));

        $patternState = DB::transaction(function () use ($data, $user, $result) {
            Report::create([
                'user_id' => $user->id,
                'problem_id' => $data['problem_id'],
                'pattern_id' => $data['pattern_id'],
                'result' => $data['result'],
                'review_duration' => $data['review_duration'] ?? null,
            ]);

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

        $feedback = ReviewFeedback::for($previousStability, $data['result'], $result);

        return response()->json([
            'message' => $feedback->message,
            'data' => new PatternStateResource($patternState),
            'meta' => [
                'schedule_advanced' => $feedback->scheduleAdvanced,
                'strength' => $feedback->strength,
                'retention_on_arrival' => $result->retrievabilityBefore,
                'next_review_due' => $patternState->next_review_due,
            ],
        ], 201);
    }
}
