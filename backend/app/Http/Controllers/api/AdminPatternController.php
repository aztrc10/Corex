<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminPatternRequest;
use App\Http\Requests\Admin\StorePatternRequest;
use App\Http\Requests\Admin\UpdatePatternRequest;
use App\Http\Resources\PatternResource;
use App\Models\Pattern;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

#[Group('Admin · Patterns', 'Gestión del catálogo de patrones. Requiere rol admin activo.')]
class AdminPatternController extends Controller
{
    private const NOT_FOUND_TYPE = 'https://corex.app/problems/not-found';

    #[Endpoint(title: 'Listar patrones', description: 'Listado paginado de patrones, con filtros opcionales.')]
    #[QueryParameter('pattern_name', 'Filtra por nombre (coincidencia parcial, insensible a mayúsculas).', required: false, example: 'binary')]
    #[QueryParameter('tier', 'Filtra por tier (1, 2 o 3).', required: false, example: 1)]
    #[QueryParameter('page', 'Número de página.', required: false, example: 1)]
    #[QueryParameter('per_page', 'Patrones por página (1-100). Por defecto 20.', required: false, example: 100)]
    #[ScrambleResponse(
        status: 200,
        description: 'Listado de patrones.',
        examples: [new Example([
            'data' => [[
                'id' => 5,
                'pattern_name' => 'Binary Search',
                'slug' => 'binary-search',
                'tier' => 1,
                'description' => 'Búsqueda en datos ordenados partiendo el espacio a la mitad.',
                'sort_order' => 4,
                'problems_per_pattern' => 2,
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ]],
            'links' => ['first' => '...', 'last' => '...', 'prev' => null, 'next' => null],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 20, 'total' => 1],
            'message' => 'Patrones obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    public function index(AdminPatternRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAnyPattern', Pattern::class);

        $filters = $request->validated();

        $patterns = Pattern::query()
            ->withCount('problems')
            ->when($filters['pattern_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['tier'] ?? null, fn ($query, $tier) => $query->where('tier', $tier))
            ->orderBy('tier')
            ->orderBy('sort_order')
            ->paginate($filters['per_page'] ?? 20)
            ->appends($request->only(['pattern_name', 'tier', 'per_page']));

        return PatternResource::collection($patterns)
            ->additional(['message' => 'Patrones obtenidos correctamente.']);
    }

    #[Endpoint(title: 'Crear patrón', description: 'Crea un patrón; el slug se deriva del nombre.')]
    #[BodyParameter('pattern_name', 'Nombre del patrón (único).', required: true, example: 'Union Find')]
    #[BodyParameter('tier', 'Tier del patrón (1, 2 o 3).', required: true, example: 3)]
    #[BodyParameter('description', 'Descripción del patrón.', required: false, example: 'Componentes conectados dinámicos.')]
    #[BodyParameter('sort_order', 'Orden dentro del tier.', required: false, example: 1)]
    #[ScrambleResponse(
        status: 201,
        description: 'Patrón creado.',
        examples: [new Example([
            'message' => 'Patrón creado correctamente.',
            'data' => [
                'id' => 20,
                'pattern_name' => 'Union Find',
                'slug' => 'union-find',
                'tier' => 3,
                'description' => 'Componentes conectados dinámicos.',
                'sort_order' => 1,
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ],
        ], 'Creado')]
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
        $this->authorize('createPattern', Pattern::class);

        $data = $request->validated();

        $pattern = Pattern::create([
            'name' => $data['pattern_name'],
            'slug' => Str::slug($data['pattern_name']),
            'tier' => $data['tier'],
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        return response()->json([
            'message' => 'Patrón creado correctamente.',
            'data' => new PatternResource($pattern),
        ], 201);
    }

    #[Endpoint(
        title: 'Ver patrón',
        description: 'Detalle de un patrón por ID o slug.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 'binary-search')]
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
                'problems_per_pattern' => 2,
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
    public function show(string $pattern): JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            return $this->problem('El patrón solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $this->authorize('viewPattern', $model);

        return response()->json([
            'message' => 'Patrón obtenido correctamente.',
            'data' => new PatternResource($model->loadCount('problems')),
        ]);
    }

    #[Endpoint(
        title: 'Actualizar patrón',
        description: 'Actualización parcial (PATCH); si cambia el nombre, se re-deriva el slug.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 5)]
    #[BodyParameter('pattern_name', 'Nuevo nombre.', required: false, example: 'Binary Search II')]
    #[BodyParameter('tier', 'Nuevo tier (1-3).', required: false, example: 1)]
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
        status: 422,
        description: 'Datos inválidos.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => ['tier' => ['El tier debe ser 1, 2 o 3.']],
        ], 'Error de validación')]
    )]
    public function update(UpdatePatternRequest $request, string $pattern): JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            return $this->problem('El patrón solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $this->authorize('updatePattern', $model);

        $data = $request->validated();
        $payload = [];

        if (isset($data['pattern_name'])) {
            $payload['name'] = $data['pattern_name'];
            $payload['slug'] = Str::slug($data['pattern_name']);
        }

        foreach (['tier', 'description', 'sort_order'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        $model->update($payload);

        return response()->json([
            'message' => 'Patrón actualizado correctamente.',
            'data' => new PatternResource($model),
        ]);
    }

    #[Endpoint(
        title: 'Eliminar patrón',
        description: 'Elimina el patrón; en cascada se limpian sus vínculos, estados y reports.'
    )]
    #[PathParameter('pattern', 'ID o slug del patrón.', example: 20)]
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
    public function destroy(string $pattern): JsonResponse
    {
        $model = $this->resolvePattern($pattern);

        if (! $model) {
            return $this->problem('El patrón solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $this->authorize('deletePattern', $model);

        $model->delete();

        return response()->json(['message' => 'Patrón eliminado correctamente.']);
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

    /**
     * Build a standardized error response in application/problem+json.
     */
    private function problem(string $detail, int $status, string $type): JsonResponse
    {
        return response()->json([
            'type' => $type,
            'title' => $this->problemTitle($status),
            'status' => $status,
            'detail' => $detail,
        ], $status, ['Content-Type' => 'application/problem+json']);
    }

    private function problemTitle(int $status): string
    {
        return match ($status) {
            404 => 'Recurso no encontrado',
            default => 'Error',
        };
    }
}
