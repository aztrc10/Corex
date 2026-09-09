<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Pattern;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;

#[Group('Roadmap', 'Mapa del catálogo: patrones (nodos) y sus prerequisitos (aristas).')]
class RoadmapController extends Controller
{
    #[Endpoint(
        title: 'Grafo del roadmap',
        description: 'Devuelve todos los patrones como nodos y sus prerequisitos como aristas, para dibujar el mapa. Es catálogo (igual para todos), sin estado por usuario.'
    )]
    #[ScrambleResponse(
        status: 200,
        description: 'Grafo del roadmap.',
        examples: [new Example([
            'message' => 'Roadmap obtenido correctamente.',
            'data' => [
                'nodes' => [
                    ['id' => 1, 'name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1, 'sort_order' => 0],
                    ['id' => 2, 'name' => 'Two Pointers', 'slug' => 'two-pointers', 'tier' => 1, 'sort_order' => 1],
                ],
                'edges' => [
                    ['pattern_id' => 2, 'prerequisite_pattern_id' => 1],
                ],
            ],
        ], 'Grafo')]
    )]
    public function index(): JsonResponse
    {
        $patterns = Pattern::query()
            ->with('prerequisites:id')
            ->orderBy('tier')
            ->orderBy('sort_order')
            ->get();

        $nodes = $patterns->map(fn (Pattern $pattern): array => [
            'id' => $pattern->id,
            'name' => $pattern->name,
            'slug' => $pattern->slug,
            'tier' => $pattern->tier,
            'sort_order' => $pattern->sort_order,
        ]);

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
}
