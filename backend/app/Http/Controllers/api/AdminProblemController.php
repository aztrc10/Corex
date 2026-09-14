<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminProblemRequest;
use App\Http\Requests\Admin\StoreProblemRequest;
use App\Http\Requests\Admin\UpdateProblemRequest;
use App\Http\Resources\ProblemResource;
use App\Models\Problem;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Group('Admin · Problems', 'Gestión de problemas del catálogo. Requiere rol admin activo.')]
class AdminProblemController extends Controller
{
    private const NOT_FOUND_TYPE = 'https://corex.app/problems/not-found';

    #[Endpoint(
        title: 'Listar problemas',
        description: 'Catálogo paginado de problemas, con filtros opcionales por título, dificultad y patrón.'
    )]
    #[QueryParameter('problem_name', 'Filtra por título (parcial, insensible a mayúsculas).', required: false, example: 'two')]
    #[QueryParameter('difficulty', 'Filtra por dificultad: easy, medium o hard.', required: false, example: 'easy')]
    #[QueryParameter('pattern', 'Filtra por patrón vinculado (ID o slug).', required: false, example: 'hashmap-hashset')]
    #[QueryParameter('page', 'Número de página.', required: false, example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Catálogo de problemas.',
        examples: [new Example([
            'data' => [[
                'id' => 1,
                'problem_name' => 'Two Sum',
                'slug' => 'two-sum',
                'url' => 'https://leetcode.com/problems/two-sum/',
                'description' => 'Dado un arreglo, encuentra dos números que sumen el objetivo.',
                'difficulty' => 'easy',
                'patterns' => [[
                    'id' => 1,
                    'pattern_name' => 'HashMap / HashSet',
                    'slug' => 'hashmap-hashset',
                    'tier' => 1,
                ]],
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ]],
            'links' => ['first' => '...', 'last' => '...', 'prev' => null, 'next' => null],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 20, 'total' => 1],
            'message' => 'Problemas obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    #[ScrambleResponse(
        status: 403,
        description: 'El usuario no es admin o está inactivo.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/forbidden',
            'title' => 'Acceso denegado',
            'status' => 403,
            'detail' => 'No tienes permisos para acceder a este recurso.',
        ], 'Sin acceso')]
    )]
    public function index(AdminProblemRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAnyProblem', Problem::class);

        $filters = $request->validated();

        $problems = Problem::query()
            ->with('patterns')
            ->when($filters['problem_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(title) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['difficulty'] ?? null, fn ($query, $difficulty) => $query->where('difficulty', $difficulty))
            ->when($filters['pattern'] ?? null, fn ($query, $pattern) => $query->whereHas(
                'patterns',
                fn ($related) => is_numeric($pattern)
                    ? $related->where('patterns.id', $pattern)
                    : $related->where('patterns.slug', $pattern),
            ))
            ->orderBy('title')
            ->paginate(20)
            ->appends($request->only(['problem_name', 'difficulty', 'pattern']));

        return ProblemResource::collection($problems)
            ->additional(['message' => 'Problemas obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Crear problema',
        description: 'Crea un problema y lo vincula a uno o varios patrones; el slug se deriva del título.'
    )]
    #[BodyParameter('problem_name', 'Título del problema (único).', required: true, example: 'Valid Parentheses')]
    #[BodyParameter('pattern_ids', 'IDs de los patrones a los que se vincula el problema.', required: true, example: [1, 4])]
    #[BodyParameter('url', 'Enlace al problema.', required: false, example: 'https://leetcode.com/problems/valid-parentheses/')]
    #[BodyParameter('description', 'Descripción del problema.', required: false, example: 'Comprueba si una cadena de paréntesis está bien formada.')]
    #[BodyParameter('difficulty', 'Dificultad: easy, medium o hard.', required: false, example: 'easy')]
    #[ScrambleResponse(
        status: 201,
        description: 'Problema creado y vinculado.',
        examples: [new Example([
            'message' => 'Problema creado y vinculado correctamente.',
            'data' => [
                'id' => 20,
                'problem_name' => 'Valid Parentheses',
                'slug' => 'valid-parentheses',
                'url' => 'https://leetcode.com/problems/valid-parentheses/',
                'difficulty' => 'easy',
                'patterns' => [[
                    'id' => 1,
                    'pattern_name' => 'HashMap / HashSet',
                    'slug' => 'hashmap-hashset',
                    'tier' => 1,
                ]],
            ],
        ], 'Creado')]
    )]
    #[ScrambleResponse(
        status: 422,
        description: 'Datos inválidos (título duplicado, dificultad inválida o patrón inexistente).',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/validation-error',
            'title' => 'Los datos enviados no son válidos',
            'status' => 422,
            'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
            'errors' => [
                'problem_name' => ['Ya existe un problema con ese título.'],
                'pattern_ids' => ['Debes vincular el problema al menos a un patrón.'],
            ],
        ], 'Error de validación')]
    )]
    public function store(StoreProblemRequest $request): JsonResponse
    {
        $this->authorize('createProblem', Problem::class);

        $data = $request->validated();

        $problem = DB::transaction(function () use ($data): Problem {
            $problem = Problem::create([
                'title' => $data['problem_name'],
                'slug' => Str::slug($data['problem_name']),
                'url' => $data['url'] ?? null,
                'description' => $data['description'] ?? null,
                'difficulty' => $data['difficulty'] ?? null,
            ]);

            $problem->patterns()->attach($data['pattern_ids']);

            return $problem;
        });

        return response()->json([
            'message' => 'Problema creado y vinculado correctamente.',
            'data' => new ProblemResource($problem->load('patterns')),
        ], 201);
    }

    #[Endpoint(
        title: 'Ver problema',
        description: 'Detalle de un problema por ID o slug, con sus patrones.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', example: 'two-sum')]
    #[ScrambleResponse(
        status: 200,
        description: 'Detalle del problema.',
        examples: [new Example([
            'message' => 'Problema obtenido correctamente.',
            'data' => [
                'id' => 1,
                'problem_name' => 'Two Sum',
                'slug' => 'two-sum',
                'difficulty' => 'easy',
                'patterns' => [['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'tier' => 1]],
            ],
        ], 'Detalle')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Problema inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found',
            'title' => 'Recurso no encontrado',
            'status' => 404,
            'detail' => 'El problema solicitado no existe.',
        ], 'No encontrado')]
    )]
    public function show(string $problem): JsonResponse
    {
        $model = $this->resolveProblem($problem);

        if (! $model) {
            return $this->problem('El problema solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $this->authorize('viewProblem', $model);

        return response()->json([
            'message' => 'Problema obtenido correctamente.',
            'data' => new ProblemResource($model->load('patterns')),
        ]);
    }

    #[Endpoint(
        title: 'Actualizar problema',
        description: 'Actualización parcial (PATCH); si cambia el título, se re-deriva el slug.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', example: 1)]
    #[BodyParameter('problem_name', 'Nuevo título.', required: false, example: 'Two Sum II')]
    #[BodyParameter('url', 'Nuevo enlace.', required: false)]
    #[BodyParameter('description', 'Nueva descripción.', required: false)]
    #[BodyParameter('difficulty', 'Nueva dificultad: easy, medium o hard.', required: false, example: 'medium')]
    #[ScrambleResponse(
        status: 200,
        description: 'Problema actualizado.',
        examples: [new Example([
            'message' => 'Problema actualizado correctamente.',
            'data' => [
                'id' => 1,
                'problem_name' => 'Two Sum II',
                'slug' => 'two-sum-ii',
                'difficulty' => 'medium',
            ],
        ], 'Actualizado')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Problema inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found',
            'title' => 'Recurso no encontrado',
            'status' => 404,
            'detail' => 'El problema solicitado no existe.',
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
            'errors' => ['difficulty' => ['La dificultad debe ser easy, medium o hard.']],
        ], 'Error de validación')]
    )]
    public function update(UpdateProblemRequest $request, string $problem): JsonResponse
    {
        $model = $this->resolveProblem($problem);

        if (! $model) {
            return $this->problem('El problema solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $this->authorize('updateProblem', $model);

        $data = $request->validated();
        $payload = [];

        if (isset($data['problem_name'])) {
            $payload['title'] = $data['problem_name'];
            $payload['slug'] = Str::slug($data['problem_name']);
        }

        foreach (['url', 'description', 'difficulty'] as $field) {
            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            }
        }

        $model->update($payload);

        return response()->json([
            'message' => 'Problema actualizado correctamente.',
            'data' => new ProblemResource($model->load('patterns')),
        ]);
    }

    #[Endpoint(
        title: 'Eliminar problema',
        description: 'Elimina el problema; en cascada se quitan sus vínculos con patrones y sus reports.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', example: 20)]
    #[ScrambleResponse(
        status: 200,
        description: 'Problema eliminado.',
        examples: [new Example([
            'message' => 'Problema eliminado correctamente.',
        ], 'Eliminado')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Problema inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found',
            'title' => 'Recurso no encontrado',
            'status' => 404,
            'detail' => 'El problema solicitado no existe.',
        ], 'No encontrado')]
    )]
    public function destroy(string $problem): JsonResponse
    {
        $model = $this->resolveProblem($problem);

        if (! $model) {
            return $this->problem('El problema solicitado no existe.', 404, self::NOT_FOUND_TYPE);
        }

        $this->authorize('deleteProblem', $model);

        $model->delete();

        return response()->json(['message' => 'Problema eliminado correctamente.']);
    }

    /**
     * Resolve a problem by its numeric id or its slug.
     */
    private function resolveProblem(string $key): ?Problem
    {
        return is_numeric($key)
            ? Problem::find($key)
            : Problem::where('slug', $key)->first();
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
