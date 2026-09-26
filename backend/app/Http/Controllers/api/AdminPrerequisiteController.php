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
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'two-pointers')]
    #[ScrambleResponse(
        status: 200,
        description: 'Prerequisitos del patrón.',
        examples: [new Example([
            'data' => [[
                'id' => 1,
                'pattern_name' => 'HashMap / HashSet',
                'slug' => 'hashmap-hashset',
                'tier' => 1,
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
    public function index(string $pattern): AnonymousResourceCollection|JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            abort(Response::HTTP_NOT_FOUND, 'El patrón solicitado no existe.');
        }

        $this->authorize('viewPattern', $model);

        $prerequisites = $model->prerequisites()->orderBy('tier')->orderBy('sort_order')->get();

        return PatternResource::collection($prerequisites)
            ->additional(['message' => 'Prerequisitos obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Agregar prerequisito',
        description: 'Vincula un patrón como prerequisito de otro. Un patrón puede tener varios prerequisitos.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'two-pointers')]
    #[BodyParameter('prerequisite_pattern_id', 'ID del patrón que será prerequisito.', required: true, example: 1)]
    #[ScrambleResponse(
        status: 201,
        description: 'Prerequisito agregado.',
        examples: [new Example([
            'message' => 'Prerequisito agregado correctamente.',
            'data' => ['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1],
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
        status: 422,
        description: 'Prerequisito inválido (self-reference, duplicado o ciclo).',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error', 'title' => 'Los datos enviados no son válidos', 'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.', 'errors' => ['prerequisite_pattern_id' => ['Eso crearía un ciclo de prerequisitos.']],
        ], 'Error de validación')]
    )]
    public function store(StorePrerequisiteRequest $request, string $pattern, PrerequisiteGraph $graph): JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            abort(Response::HTTP_NOT_FOUND, 'El patrón solicitado no existe.');
        }

        $this->authorize('updatePattern', $model);

        $prerequisiteId = (int) $request->validated()['prerequisite_pattern_id'];
        $graph->writeWithoutCycle($model->id, $prerequisiteId, fn () => $model->prerequisites()->syncWithoutDetaching($prerequisiteId));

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
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'two-pointers')]
    #[PathParameter('prerequisite', 'ID o slug del prerequisito actual a reemplazar.', example: 'hashmap-hashset')]
    #[BodyParameter('prerequisite_pattern_id', 'ID del nuevo patrón prerequisito.', required: true, example: 3)]
    #[ScrambleResponse(
        status: 200,
        description: 'Prerequisito reapuntado.',
        examples: [new Example([
            'message' => 'Prerequisito actualizado correctamente.',
            'data' => ['id' => 3, 'pattern_name' => 'Sliding Window', 'slug' => 'sliding-window', 'tier' => 1],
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
        status: 422,
        description: 'Nuevo prerequisito inválido (self-reference, duplicado o ciclo).',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error', 'title' => 'Los datos enviados no son válidos', 'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.', 'errors' => ['prerequisite_pattern_id' => ['Eso crearía un ciclo de prerequisitos.']],
        ], 'Error de validación')]
    )]
    public function update(UpdatePrerequisiteRequest $request, string $pattern, string $prerequisite, PrerequisiteGraph $graph): JsonResponse
    {
        $model = $this->resolvePattern($pattern);
        $current = $this->resolvePattern($prerequisite);

        if (! $model || ! $current) {
            abort(Response::HTTP_NOT_FOUND, 'El prerequisito solicitado no existe.');
        }

        $this->authorize('updatePattern', $model);

        if (! $model->prerequisites()->whereKey($current->id)->exists()) {
            abort(Response::HTTP_NOT_FOUND, 'El prerequisito solicitado no existe.');
        }

        $newId = (int) $request->validated()['prerequisite_pattern_id'];

        $graph->writeWithoutCycle($model->id, $newId, function () use ($model, $current, $newId): void {
            $model->prerequisites()->detach($current->id);
            $model->prerequisites()->syncWithoutDetaching($newId);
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
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'two-pointers')]
    #[PathParameter('prerequisite', 'ID o slug del prerequisito a quitar.', example: 'hashmap-hashset')]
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
    public function destroy(string $pattern, string $prerequisite): JsonResponse
    {
        $model = $this->resolvePattern($pattern);
        $current = $this->resolvePattern($prerequisite);

        if (! $model || ! $current) {
            abort(Response::HTTP_NOT_FOUND, 'El prerequisito solicitado no existe.');
        }

        $this->authorize('updatePattern', $model);

        if (! $model->prerequisites()->whereKey($current->id)->exists()) {
            abort(Response::HTTP_NOT_FOUND, 'El prerequisito solicitado no existe.');
        }

        $model->prerequisites()->detach($current->id);

        return response()->json(['message' => 'Prerequisito eliminado correctamente.']);
    }

    /**
     * Resolve a pattern by its numeric id or its slug.
     */
    private function resolvePattern(string $key): ?Pattern
    {
        return is_numeric($key)
            ? Pattern::find($key)
            : Pattern::where('slug', $key)->first();
    }
}
