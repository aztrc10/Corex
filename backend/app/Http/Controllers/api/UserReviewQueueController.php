<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewQueueResource;
use App\Services\Fsrs\ReviewCooldown;
use App\Services\Review\ReviewQueue;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Review queue', 'Cola de repaso guiada: qué patrón toca ahora y con qué problema practicarlo.')]
class UserReviewQueueController extends Controller
{
    #[Endpoint(
        title: 'Cola de repaso',
        description: 'Patrones que el usuario debe repasar ahora mismo, del más urgente al menos urgente, cada uno con un problema sugerido. Solo entran los repasos que FSRS sí recalcularía: los vencidos y los que vencen dentro de la ventana de enfriamiento. Dentro de cada patrón se sugiere el problema que el usuario lleva más tiempo sin intentar, y los que nunca ha intentado van primero. Solo lectura.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Cola de repaso del usuario.',
        examples: [
            new Example([
                'message' => 'Cola de repaso obtenida correctamente.',
                'data' => [
                    'today' => '2026-09-22',
                    'horizon_hours' => 12,
                    'items' => [
                        [
                            'pattern' => ['id' => 2, 'pattern_name' => 'Two Pointers', 'slug' => 'two-pointers', 'tier' => 1],
                            'state' => ['state' => 'review', 'stability' => 6.2, 'difficulty' => 5.4, 'retention' => 0.86, 'strength' => 'fragile', 'last_review' => '2026-09-16T10:00:00.000000Z', 'next_review_due' => '2026-09-21T10:00:00.000000Z'],
                            'due_date' => '2026-09-21',
                            'is_overdue' => true,
                            'suggested_problem' => [
                                'id' => 31,
                                'problem_name' => 'Container With Most Water',
                                'slug' => 'container-with-most-water',
                                'url' => 'https://leetcode.com/problems/container-with-most-water/',
                                'platform' => 'leetcode',
                                'difficulty' => 'medium',
                                'patterns' => [['id' => 2, 'pattern_name' => 'Two Pointers', 'slug' => 'two-pointers', 'tier' => 1]],
                                'last_attempted_at' => null,
                            ],
                        ],
                    ],
                ],
            ], 'Con repasos pendientes'),
            new Example([
                'message' => 'Cola de repaso obtenida correctamente.',
                'data' => [
                    'today' => '2026-09-22',
                    'horizon_hours' => 12,
                    'items' => [],
                ],
            ], 'Al día'),
            new Example([
                'message' => 'Cola de repaso obtenida correctamente.',
                'data' => [
                    'today' => '2026-09-22',
                    'horizon_hours' => 12,
                    'items' => [
                        [
                            'pattern' => ['id' => 9, 'pattern_name' => 'Union Find', 'slug' => 'union-find', 'tier' => 3],
                            'state' => ['state' => 'review', 'stability' => 2.1, 'difficulty' => 7.8, 'retention' => 0.71, 'strength' => 'fragile', 'last_review' => '2026-09-20T10:00:00.000000Z', 'next_review_due' => '2026-09-22T10:00:00.000000Z'],
                            'due_date' => '2026-09-22',
                            'is_overdue' => false,
                            'suggested_problem' => null,
                        ],
                    ],
                ],
            ], 'Patrón sin problemas asociados'),
        ]
    )]
    public function index(Request $request, ReviewQueue $queue): JsonResponse
    {
        $now = now();

        return (new ReviewQueueResource([
            'today' => $now->copy()->timezone((string) config('app.display_timezone'))->toDateString(),
            'horizon_hours' => ReviewCooldown::HOURS,
            'items' => $queue->for($request->user()->id, $now),
        ]))
            ->additional(['message' => 'Cola de repaso obtenida correctamente.'])
            ->response();
    }
}
