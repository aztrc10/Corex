<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PatternResource;
use App\Http\Resources\PatternStateResource;
use App\Models\PatternState;
use App\Models\Report;
use App\Services\Fsrs\PatternStrength;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Overview', 'Panel del usuario: métricas y su último patrón practicado.')]
class UserOverviewController extends Controller
{
    #[Endpoint(
        title: 'Resumen del usuario',
        description: 'Métricas del usuario autenticado y el estado de su último patrón practicado (para la gráfica).'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Resumen obtenido correctamente.',
        examples: [new Example([
            'message' => 'Resumen del usuario obtenido correctamente.',
            'data' => [
                'metrics' => ['patterns_started' => 5, 'due_now' => 2, 'total_reports' => 23],
                'strength_breakdown' => ['building' => 1, 'fragile' => 2, 'growing' => 1, 'solid' => 1],
                'last_practiced' => [
                    'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1],
                    'state' => ['id' => 7, 'pattern_id' => 1, 'state' => 'review', 'stability' => 12.4, 'next_review_due' => '2026-09-20T10:00:00.000000Z'],
                ],
            ],
        ], 'Overview del usuario')]
    )]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $now = now();

        $states = PatternState::where('user_id', $user->id)->get();

        $strengthBreakdown = ['building' => 0, 'fragile' => 0, 'growing' => 0, 'solid' => 0];
        foreach ($states as $state) {
            $strengthBreakdown[PatternStrength::for($state->state, $state->stability)]++;
        }

        $lastReport = Report::where('user_id', $user->id)
            ->with('pattern')
            ->latest('created_at')
            ->latest('id')
            ->first();

        $lastPracticed = null;
        if ($lastReport) {
            $lastState = $states->firstWhere('pattern_id', $lastReport->pattern_id);
            $lastPracticed = [
                'pattern' => new PatternResource($lastReport->pattern),
                'state' => $lastState ? new PatternStateResource($lastState) : null,
            ];
        }

        return response()->json([
            'message' => 'Resumen del usuario obtenido correctamente.',
            'data' => [
                'metrics' => [
                    'patterns_started' => $states->count(),
                    'due_now' => $states->filter(
                        fn (PatternState $state) => $state->next_review_due && $state->next_review_due->lte($now)
                    )->count(),
                    'total_reports' => Report::where('user_id', $user->id)->count(),
                ],
                'strength_breakdown' => $strengthBreakdown,
                'last_practiced' => $lastPracticed,
            ],
        ]);
    }
}
