<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\PatternState;
use App\Services\Fsrs\Retrievability;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Schedule', 'Calendario de repasos del usuario según FSRS.')]
class UserScheduleController extends Controller
{
    #[Endpoint(
        title: 'Calendario de repasos',
        description: 'Repasos agendados del usuario (patrones con próxima fecha FSRS), ordenados por fecha, para pintar el calendario y la agenda. Solo lectura.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Repasos agendados del usuario.',
        examples: [new Example([
            'message' => 'Calendario de repasos obtenido correctamente.',
            'data' => [
                'today' => '2026-09-15',
                'reviews' => [
                    [
                        'pattern' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1],
                        'state' => 'review',
                        'next_review_due' => '2026-09-13T10:00:00.000000Z',
                        'due_date' => '2026-09-13',
                        'retention' => 0.76,
                        'is_overdue' => true,
                    ],
                    [
                        'pattern' => ['id' => 4, 'pattern_name' => 'Sliding Window', 'slug' => 'sliding-window', 'tier' => 2],
                        'state' => 'review',
                        'next_review_due' => '2026-09-20T10:00:00.000000Z',
                        'due_date' => '2026-09-20',
                        'retention' => 0.98,
                        'is_overdue' => false,
                    ],
                ],
            ],
        ], 'Calendario')]
    )]
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $now = now();
        $timezone = (string) config('app.display_timezone');

        $states = PatternState::query()
            ->where('user_id', $user->id)
            ->whereNotNull('next_review_due')
            ->with('pattern')
            ->orderBy('next_review_due')
            ->get();

        $reviews = $states
            ->filter(fn (PatternState $state): bool => $state->pattern !== null)
            ->map(fn (PatternState $state): array => [
                'pattern' => [
                    'id' => $state->pattern->id,
                    'pattern_name' => $state->pattern->name,
                    'slug' => $state->pattern->slug,
                    'tier' => $state->pattern->tier,
                ],
                'state' => $state->state,
                'next_review_due' => $state->next_review_due,
                'due_date' => $state->next_review_due->copy()->timezone($timezone)->toDateString(),
                'retention' => Retrievability::at($state->stability, $state->last_review, $now),
                'is_overdue' => $state->next_review_due->lt($now),
            ])
            ->values()
            ->all();

        return response()->json([
            'message' => 'Calendario de repasos obtenido correctamente.',
            'data' => [
                'today' => $now->copy()->timezone($timezone)->toDateString(),
                'reviews' => $reviews,
            ],
        ]);
    }
}
