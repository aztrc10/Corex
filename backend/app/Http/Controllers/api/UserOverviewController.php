<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserOverviewResource;
use App\Services\Overview\UserOverview;
use App\Services\Practice\RatingCheck;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Overview', 'Panel del usuario: métricas, estado de memoria y actividad reciente.')]
class UserOverviewController extends Controller
{
    #[Endpoint(
        title: 'Resumen del usuario',
        description: 'Métricas del usuario: desglose por fuerza y resultado, repasos, actividad de 14 días, último report y curva de su último patrón. `reviews.due_this_week` incluye vencidos (el de `/user/patterns` no). `review_queue` lista todos los patrones con fecha; lo que toca ahora está en `/user/review-queue`.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Resumen obtenido correctamente.',
        examples: [new Example([
            'message' => 'Resumen del usuario obtenido correctamente.',
            'data' => [
                'metrics' => [
                    'total_reports' => 128,
                    'reports_last_7_days' => 9,
                    'solved_without_hint' => 87,
                    'average_review_duration_ms' => 860000,
                ],
                'strength_breakdown' => ['building' => 3, 'fragile' => 2, 'growing' => 5, 'solid' => 4],
                'reviews' => ['pending' => 2, 'overdue' => 1, 'due_this_week' => 2],
                'result_breakdown' => ['easy_solved' => 19, 'solved' => 68, 'hinted' => 24, 'failed' => 17],
                'activity' => [['date' => '2026-09-14', 'count' => 2]],
                'review_queue' => [[
                    'pattern' => ['id' => 25, 'pattern_name' => 'Union-Find', 'slug' => 'union-find', 'tier' => 3],
                    'next_review_due' => '2026-09-13T10:00:00.000000Z',
                    'retention' => 0.76,
                ]],
                'last_practiced' => [
                    'pattern' => ['id' => 3, 'pattern_name' => 'Sliding Window', 'slug' => 'sliding-window', 'tier' => 1, 'track' => 'both', 'description' => 'Ventana que se desliza sobre un arreglo o cadena.', 'sort_order' => 2, 'created_at' => '2026-09-01T00:00:00.000000Z', 'updated_at' => '2026-09-01T00:00:00.000000Z'],
                    'state' => ['id' => 7, 'pattern_id' => 3, 'state' => 'review', 'stability' => 12.4, 'difficulty' => 5.83, 'step' => null, 'last_review' => '2026-09-12T21:04:00.000000Z', 'next_review_due' => '2026-09-24T10:00:00.000000Z', 'retrievability' => 1.0, 'retention' => 0.98, 'strength' => 'growing', 'created_at' => '2026-09-02T18:30:00.000000Z', 'updated_at' => '2026-09-12T21:04:00.000000Z'],
                    'retention' => 0.98,
                    'strength' => 'growing',
                    'attempts' => 17,
                    'curve' => [
                        'desired_retention' => 0.9,
                        'points' => [['at' => '2026-09-12T21:04:00.000000Z', 'retention' => 1.0]],
                    ],
                ],
                'last_report' => [
                    'id' => 128,
                    'result' => 'solved',
                    'review_duration' => 401000,
                    'created_at' => '2026-09-12T21:04:00.000000Z',
                    'problem' => ['id' => 31, 'problem_name' => 'Longest Substring Without Repeating Characters', 'slug' => 'longest-substring-without-repeating-characters', 'url' => 'https://leetcode.com/problems/longest-substring-without-repeating-characters/', 'difficulty' => 'medium', 'platform' => 'leetcode', 'source' => 'catalog'],
                    'pattern' => ['id' => 3, 'pattern_name' => 'Sliding Window', 'slug' => 'sliding-window', 'tier' => 1],
                ],
                'rating_check' => [['platform' => 'codeforces', 'rating' => 1400, 'above' => 1600, 'solved_above' => 4]],
            ],
        ], 'Overview del usuario')]
    )]
    public function userOverview(Request $request, UserOverview $overview, RatingCheck $ratingCheck): JsonResponse
    {
        return (new UserOverviewResource([
            ...$overview->for($request->user()->id, now(), (string) config('app.display_timezone')),
            'rating_check' => $ratingCheck->for($request->user()),
        ]))
            ->additional(['message' => 'Resumen del usuario obtenido correctamente.'])
            ->response();
    }
}
