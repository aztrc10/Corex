<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Pattern;
use App\Models\PatternState;
use App\Services\Fsrs\PatternStrength;
use App\Services\Fsrs\Retrievability;
use Carbon\CarbonInterface;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Roadmap', 'Mapa del catálogo: patrones (nodos), sus prerequisitos (aristas) y el estado FSRS del usuario en cada nodo.')]
class RoadmapController extends Controller
{
    #[Endpoint(
        title: 'Grafo del roadmap',
        description: 'Devuelve todos los patrones como nodos y sus prerequisitos como aristas, para dibujar el mapa. El catálogo (tiers, orden, prerequisitos) es igual para todos; cada nodo trae además el estado FSRS del usuario autenticado sobre ese patrón (fuerza, retención actual y próximo repaso), o `null` si aún no lo ha practicado.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Grafo del roadmap con el estado del usuario por nodo.',
        examples: [new Example([
            'message' => 'Roadmap obtenido correctamente.',
            'data' => [
                'nodes' => [
                    [
                        'id' => 1,
                        'name' => 'HashMap / HashSet',
                        'slug' => 'hashmap-hashset',
                        'tier' => 1,
                        'sort_order' => 0,
                        'description' => 'Guardar datos para encontrarlos al instante después, sin recorrer toda la lista.',
                        'problems_count' => 5,
                        'state' => [
                            'strength' => 'solid',
                            'retention' => 0.93,
                            'next_review_due' => '2026-09-20T10:00:00.000000Z',
                            'is_overdue' => false,
                        ],
                    ],
                    [
                        'id' => 2,
                        'name' => 'Two Pointers',
                        'slug' => 'two-pointers',
                        'tier' => 1,
                        'sort_order' => 1,
                        'description' => 'Recorrer una lista ordenada con dos posiciones que se mueven una hacia la otra.',
                        'problems_count' => 4,
                        'state' => null,
                    ],
                ],
                'edges' => [
                    ['pattern_id' => 2, 'prerequisite_pattern_id' => 1],
                ],
            ],
        ], 'Grafo')]
    )]
    public function index(Request $request): JsonResponse
    {
        $now = now();
        $userId = $request->user()->id;

        $patterns = Pattern::query()
            ->with('prerequisites:id')
            ->withCount('problems')
            ->orderBy('tier')
            ->orderBy('sort_order')
            ->get();

        $states = PatternState::query()
            ->where('user_id', $userId)
            ->whereIn('pattern_id', $patterns->pluck('id'))
            ->get()
            ->keyBy('pattern_id');

        $nodes = $patterns->map(function (Pattern $pattern) use ($states, $now): array {
            $state = $states->get($pattern->id);

            return [
                'id' => $pattern->id,
                'name' => $pattern->name,
                'slug' => $pattern->slug,
                'tier' => $pattern->tier,
                'sort_order' => $pattern->sort_order,
                'description' => $pattern->description,
                'problems_count' => $pattern->problems_count,
                'state' => $state === null ? null : $this->stateFor($state, $now),
            ];
        });

        $edges = $patterns->flatMap(
            fn (Pattern $pattern) => $pattern->prerequisites->map(fn (Pattern $prerequisite): array => [
                'pattern_id' => $pattern->id,
                'prerequisite_pattern_id' => $prerequisite->id,
            ])
        )->values();

        return response()->json([
            'message' => 'Roadmap obtenido correctamente.',
            'data' => [
                'nodes' => $nodes,
                'edges' => $edges,
            ],
        ]);
    }

    /**
     * The user's memory state for one node, trimmed to what the roadmap needs to draw urgency
     * and strength — the full FSRS state (stability, difficulty, step, ...) belongs to
     * PatternStateResource, not to this graph summary.
     *
     * @return array{strength: string, retention: float|null, next_review_due: string|null, is_overdue: bool}
     */
    private function stateFor(PatternState $state, CarbonInterface $now): array
    {
        return [
            'strength' => PatternStrength::for($state->state, $state->stability),
            'retention' => Retrievability::at($state->stability, $state->last_review, $now),
            'next_review_due' => $state->next_review_due,
            'is_overdue' => $state->next_review_due !== null && $state->next_review_due->lt($now),
        ];
    }
}
