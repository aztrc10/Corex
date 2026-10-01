<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RoadmapResource;
use App\Models\Pattern;
use App\Models\PatternState;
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

        return (new RoadmapResource([
            'patterns' => $patterns,
            'states' => $states,
            'now' => $now,
        ]))
            ->additional(['message' => 'Roadmap obtenido correctamente.'])
            ->response();
    }
}
