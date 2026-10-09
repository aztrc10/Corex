<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePrerequisiteRequest;
use App\Http\Requests\Admin\UpdatePrerequisiteRequest;
use App\Http\Resources\PatternResource;
use App\Models\Pattern;
use App\Services\Catalog\PrerequisiteGraph;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Admin · Prerequisites', 'Prerequisitos entre patrones (aristas del roadmap). Requiere rol admin activo.')]
class AdminPrerequisiteController extends Controller
{
    #[Endpoint(
        title: 'Listar prerequisitos de un patrón',
        description: 'Devuelve los patrones que son prerequisito directo del patrón indicado.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 'two-pointers')]
    #[ScrambleResponse(
        status: 200,
        description: 'Prerequisitos del patrón.',
        examples: [new Example([
            'data' => [[
                'id' => 8,
                'pattern_name' => 'Sorting',
                'slug' => 'sorting',
                'tier' => 1,
                'track' => 'both',
                'description' => 'Ordenar los datos primero, porque con el orden correcto la solución se vuelve un simple recorrido...',
                'sort_order' => 7,
                'created_at' => '2026-09-01T10:00:00.000000Z',
                'updated_at' => '2026-09-01T10:00:00.000000Z',
            ]],
            'message' => 'Prerequisitos obtenidos correctamente.',
        ], 'Listado')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Patrón inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found',
            'title' => 'Recurso no encontrado',
            'status' => 404,
            'detail' => 'El patrón solicitado no existe.',
        ], 'No encontrado')]
    )]
    public function index(Pattern $pattern): AnonymousResourceCollection
    {
        $prerequisites = $pattern->prerequisites()->orderBy('tier')->orderBy('sort_order')->get();

        return PatternResource::collection($prerequisites)
            ->additional(['message' => 'Prerequisitos obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Agregar prerequisito',
        description: 'Vincula un patrón como prerequisito de otro. Un patrón puede tener varios prerequisitos.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 'two-pointers')]
    #[BodyParameter('prerequisite_pattern_id', 'ID del patrón que será prerequisito.', required: true, example: 1)]
    #[ScrambleResponse(
        status: 201,
        description: 'Prerequisito agregado.',
        examples: [new Example([
            'message' => 'Prerequisito agregado correctamente.',
            'data' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1, 'track' => 'both', 'description' => 'Guardar datos para encontrarlos al instante...', 'sort_order' => 0, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z'],
        ], 'Creado')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Patrón inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El patrón solicitado no existe.',
        ], 'No encontrado')]
    )]
    #[ScrambleResponse(
        status: 409,
        description: 'Otra escritura de prerequisitos sigue en proceso; no se guardó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/request-in-progress',
            'title' => 'Solicitud en curso',
            'status' => 409,
            'detail' => 'Otra solicitud sobre este recurso sigue en proceso. Inténtalo de nuevo en unos segundos.',
        ], 'Escritura en curso')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'Prerequisito inválido (self-reference, duplicado o ciclo).',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error', 'title' => 'Los datos enviados no son válidos', 'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.', 'errors' => ['prerequisite_pattern_id' => ['Eso crearía un ciclo de prerequisitos.']],
        ], 'Error de validación')]
    )]
    public function store(StorePrerequisiteRequest $request, Pattern $pattern, PrerequisiteGraph $graph): JsonResponse
    {
        $prerequisiteId = (int) $request->validated()['prerequisite_pattern_id'];
        $graph->writeWithoutCycle($pattern->id, $prerequisiteId, fn () => $pattern->prerequisites()->syncWithoutDetaching($prerequisiteId));

        return (new PatternResource(Pattern::find($prerequisiteId)))
            ->additional([
                'message' => 'Prerequisito agregado correctamente.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[Endpoint(
        title: 'Reapuntar prerequisito',
        description: 'Cambia una arista de prerequisito existente para que apunte a otro patrón.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 'two-pointers')]
    #[PathParameter('prerequisite', 'ID o slug del prerequisito actual a reemplazar.', type: 'string', example: 'hashmap-hashset')]
    #[BodyParameter('prerequisite_pattern_id', 'ID del nuevo patrón prerequisito.', required: true, example: 3)]
    #[ScrambleResponse(
        status: 200,
        description: 'Prerequisito reapuntado.',
        examples: [new Example([
            'message' => 'Prerequisito actualizado correctamente.',
            'data' => ['id' => 3, 'pattern_name' => 'Sliding Window', 'slug' => 'sliding-window', 'tier' => 1, 'track' => 'both', 'description' => 'Mantener una ventana que se desliza sobre la lista.', 'sort_order' => 2, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z'],
        ], 'Actualizado')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Patrón o arista inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El prerequisito solicitado no existe.',
        ], 'No encontrado')]
    )]
    #[ScrambleResponse(
        status: 409,
        description: 'Otra escritura de prerequisitos sigue en proceso; no se guardó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/request-in-progress',
            'title' => 'Solicitud en curso',
            'status' => 409,
            'detail' => 'Otra solicitud sobre este recurso sigue en proceso. Inténtalo de nuevo en unos segundos.',
        ], 'Escritura en curso')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'Nuevo prerequisito inválido (self-reference, duplicado o ciclo).',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error', 'title' => 'Los datos enviados no son válidos', 'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.', 'errors' => ['prerequisite_pattern_id' => ['Eso crearía un ciclo de prerequisitos.']],
        ], 'Error de validación')]
    )]
    public function update(UpdatePrerequisiteRequest $request, Pattern $pattern, Pattern $prerequisite, PrerequisiteGraph $graph): JsonResponse
    {
        $newId = (int) $request->validated()['prerequisite_pattern_id'];

        $graph->writeWithoutCycle($pattern->id, $newId, function () use ($pattern, $prerequisite, $newId): void {
            $pattern->prerequisites()->detach($prerequisite->id);
            $pattern->prerequisites()->syncWithoutDetaching($newId);
        });

        return (new PatternResource(Pattern::findOrFail($newId)))
            ->additional([
                'message' => 'Prerequisito actualizado correctamente.',
            ])
            ->response();
    }

    #[Endpoint(
        title: 'Quitar prerequisito',
        description: 'Elimina la arista de prerequisito entre los dos patrones.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 'two-pointers')]
    #[PathParameter('prerequisite', 'ID o slug del prerequisito a quitar.', type: 'string', example: 'hashmap-hashset')]
    #[ScrambleResponse(status: 200, description: 'Prerequisito eliminado.', examples: [new Example([
        'message' => 'Prerequisito eliminado correctamente.',
    ], 'Eliminado')])]
    #[ScrambleResponse(
        status: 404,
        description: 'Patrón o arista inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El prerequisito solicitado no existe.',
        ], 'No encontrado')]
    )]
    public function destroy(Pattern $pattern, Pattern $prerequisite): JsonResponse
    {
        $pattern->prerequisites()->detach($prerequisite->id);

        return response()->json(['message' => 'Prerequisito eliminado correctamente.']);
    }
}
