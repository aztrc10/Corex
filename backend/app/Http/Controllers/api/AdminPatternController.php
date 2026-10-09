<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminPatternRequest;
use App\Http\Requests\Admin\StorePatternRequest;
use App\Http\Requests\Admin\UpdatePatternRequest;
use App\Http\Resources\PatternResource;
use App\Models\Pattern;
use App\Services\Catalog\DeleteCatalogEntry;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

#[Group('Admin · Patterns', 'Gestión del catálogo de patrones. Requiere rol admin activo.')]
class AdminPatternController extends Controller
{
    #[Endpoint(title: 'Listar patrones', description: 'Listado paginado de patrones, con filtros opcionales.')]
    #[QueryParameter('pattern_name', 'Filtra por nombre (coincidencia parcial, insensible a mayúsculas).', required: false, example: 'binary')]
    #[QueryParameter('tier', 'Filtra por tier (1 a 5).', required: false, example: 1)]
    #[QueryParameter('per_page', 'Patrones por página (1 a 100, 20 por defecto).', required: false, type: 'int', example: 20)]
    #[QueryParameter('page', 'Número de página.', required: false, type: 'int', example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Listado de patrones.',
        examples: [new Example([
            'data' => [[
                'id' => 5,
                'pattern_name' => 'Binary Search',
                'slug' => 'binary-search',
                'tier' => 1,
                'track' => 'both',
                'description' => 'Búsqueda en datos ordenados partiendo el espacio a la mitad.',
                'sort_order' => 4,
                'problems_per_pattern' => 2,
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ]],
            'links' => ['first' => 'http://127.0.0.1:8000/api/admin/patterns?page=1', 'last' => 'http://127.0.0.1:8000/api/admin/patterns?page=1', 'prev' => null, 'next' => null],
            'meta' => [
                'current_page' => 1,
                'from' => 1,
                'last_page' => 1,
                'links' => [
                    ['url' => null, 'label' => '&laquo; Previous', 'page' => null, 'active' => false],
                    ['url' => 'http://127.0.0.1:8000/api/admin/patterns?page=1', 'label' => '1', 'page' => 1, 'active' => true],
                    ['url' => null, 'label' => 'Next &raquo;', 'page' => null, 'active' => false],
                ],
                'path' => 'http://127.0.0.1:8000/api/admin/patterns',
                'per_page' => 20,
                'to' => 1,
                'total' => 1,
            ],
            'message' => 'Patrones obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    public function index(AdminPatternRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $patterns = Pattern::query()
            ->withCount('problems')
            ->when($filters['pattern_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['tier'] ?? null, fn ($query, $tier) => $query->where('tier', $tier))
            ->orderBy('tier')
            ->orderBy('sort_order')
            ->paginate((int) ($filters['per_page'] ?? 20))
            ->appends($request->only(['pattern_name', 'tier', 'per_page']));

        return PatternResource::collection($patterns)
            ->additional(['message' => 'Patrones obtenidos correctamente.']);
    }

    #[Endpoint(title: 'Crear patrón', description: 'Crea un patrón; el slug se deriva del nombre.')]
    #[BodyParameter('pattern_name', 'Nombre del patrón (único).', required: true, example: 'XOR Basis')]
    #[BodyParameter('tier', 'Tier del patrón (1 a 5).', required: true, example: 5)]
    #[BodyParameter('track', 'Quién lo practica: interview, competitive o both (por defecto).', required: false, example: 'competitive')]
    #[BodyParameter('description', 'Descripción del patrón.', required: false, example: 'Guardar una base de números independientes en XOR para saber qué valores se pueden formar.')]
    #[BodyParameter('sort_order', 'Orden dentro del tier.', required: false, example: 18)]
    #[ScrambleResponse(
        status: 201,
        description: 'Patrón creado.',
        examples: [new Example([
            'message' => 'Patrón creado correctamente.',
            'data' => [
                'id' => 83,
                'pattern_name' => 'XOR Basis',
                'slug' => 'xor-basis',
                'tier' => 5,
                'track' => 'competitive',
                'description' => 'Guardar una base de números independientes en XOR para saber qué valores se pueden formar.',
                'sort_order' => 18,
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ],
        ], 'Creado')]
    )]
    #[ScrambleResponse(
        status: 409,
        description: 'Otra solicitud guardó el mismo slug al mismo tiempo; no se guardó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/conflict',
            'title' => 'Conflicto',
            'status' => 409,
            'detail' => 'El recurso entra en conflicto con uno existente. Revisa los datos e inténtalo de nuevo.',
        ], 'Slug en conflicto')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'Datos inválidos.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => ['pattern_name' => ['Ya existe un patrón con ese nombre.']],
        ], 'Error de validación')]
    )]
    public function store(StorePatternRequest $request): JsonResponse
    {
        $pattern = Pattern::create($request->modelAttributes());

        return (new PatternResource($pattern))
            ->additional([
                'message' => 'Patrón creado correctamente.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[Endpoint(
        title: 'Ver patrón',
        description: 'Detalle de un patrón por ID o slug.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 'binary-search')]
    #[ScrambleResponse(
        status: 200,
        description: 'Detalle del patrón.',
        examples: [new Example([
            'message' => 'Patrón obtenido correctamente.',
            'data' => [
                'id' => 5,
                'pattern_name' => 'Binary Search',
                'slug' => 'binary-search',
                'tier' => 1,
                'track' => 'both',
                'description' => 'Búsqueda en datos ordenados partiendo el espacio a la mitad.',
                'sort_order' => 4,
                'problems_per_pattern' => 2,
                'created_at' => '2026-09-01T10:00:00.000000Z',
                'updated_at' => '2026-09-01T10:00:00.000000Z',
            ],
        ], 'Detalle')]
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
    public function show(Pattern $pattern): JsonResponse
    {
        return (new PatternResource($pattern->loadCount('problems')))
            ->additional([
                'message' => 'Patrón obtenido correctamente.',
            ])
            ->response();
    }

    #[Endpoint(
        title: 'Actualizar patrón',
        description: 'Actualización parcial (PATCH); si cambia el nombre, se re-deriva el slug.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 5)]
    #[BodyParameter('pattern_name', 'Nuevo nombre.', required: false, example: 'Binary Search II')]
    #[BodyParameter('tier', 'Nuevo tier (1 a 5).', required: false, example: 1)]
    #[BodyParameter('track', 'Nuevo track: interview, competitive o both.', required: false, example: 'both')]
    #[BodyParameter('description', 'Nueva descripción.', required: false)]
    #[BodyParameter('sort_order', 'Nuevo orden.', required: false, example: 4)]
    #[ScrambleResponse(
        status: 200,
        description: 'Patrón actualizado.',
        examples: [new Example([
            'message' => 'Patrón actualizado correctamente.',
            'data' => [
                'id' => 5,
                'pattern_name' => 'Binary Search II',
                'slug' => 'binary-search-ii',
                'tier' => 1,
                'track' => 'both',
                'description' => 'Búsqueda en datos ordenados partiendo el espacio a la mitad.',
                'sort_order' => 4,
                'created_at' => '2026-09-01T10:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ],
        ], 'Actualizado')]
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
    #[ScrambleResponse(
        status: 409,
        description: 'Otra solicitud guardó el mismo slug al mismo tiempo; no se guardó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/conflict',
            'title' => 'Conflicto',
            'status' => 409,
            'detail' => 'El recurso entra en conflicto con uno existente. Revisa los datos e inténtalo de nuevo.',
        ], 'Slug en conflicto')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'Datos inválidos.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => ['tier' => ['El tier debe ser un número del 1 al 5.']],
        ], 'Error de validación')]
    )]
    public function update(UpdatePatternRequest $request, Pattern $pattern): JsonResponse
    {
        $pattern->update($request->modelAttributes());

        return (new PatternResource($pattern))
            ->additional([
                'message' => 'Patrón actualizado correctamente.',
            ])
            ->response();
    }

    #[Endpoint(
        title: 'Eliminar patrón',
        description: 'Elimina el patrón junto con sus vínculos con problemas y prerequisitos. Si algún usuario ya reportó intentos sobre él, no se elimina: sus reportes son historial de aprendizaje.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', type: 'string', example: 20)]
    #[ScrambleResponse(
        status: 200,
        description: 'Patrón eliminado.',
        examples: [new Example([
            'message' => 'Patrón eliminado correctamente.',
        ], 'Eliminado')]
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
    #[ScrambleResponse(
        status: 409,
        description: 'Hay reportes de usuarios sobre el patrón; se conservan como su historial y no se eliminó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/resource-in-use',
            'title' => 'Recurso en uso',
            'status' => 409,
            'detail' => 'No se puede eliminar el patrón porque tiene reportes de usuarios; se conservan como su historial.',
        ], 'Con reportes')]
    )]
    public function destroy(Pattern $pattern, DeleteCatalogEntry $deleteEntry): JsonResponse
    {
        $deleteEntry->handle($pattern);

        return response()->json(['message' => 'Patrón eliminado correctamente.']);
    }
}
