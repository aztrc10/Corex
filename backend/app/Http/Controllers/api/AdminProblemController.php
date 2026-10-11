<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminProblemRequest;
use App\Http\Requests\Admin\StoreProblemRequest;
use App\Http\Requests\Admin\UpdateProblemRequest;
use App\Http\Resources\ProblemResource;
use App\Models\Problem;
use App\Services\Catalog\DeleteCatalogEntry;
use Dedoc\Scramble\Attributes\BodyParameter;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Dedoc\Scramble\Attributes\WithRelations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Group('Admin · Problems', 'Gestión de problemas del catálogo. Requiere rol admin activo.')]
class AdminProblemController extends Controller
{
    #[Endpoint(
        title: 'Listar problemas',
        description: 'Catálogo paginado de problemas, con filtros opcionales por título, dificultad y patrón.'
    )]
    #[QueryParameter('problem_name', 'Filtra por título (parcial, insensible a mayúsculas).', required: false, example: 'two')]
    #[QueryParameter('difficulty', 'Filtra por dificultad: easy, medium o hard.', required: false, example: 'easy')]
    #[QueryParameter('pattern', 'Filtra por patrón vinculado (ID o slug).', required: false, example: 'hashmap-hashset')]
    #[QueryParameter('page', 'Número de página.', required: false, type: 'int', example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Catálogo de problemas.',
        examples: [new Example([
            'data' => [[
                'id' => 1,
                'problem_name' => 'Two Sum',
                'slug' => 'two-sum',
                'url' => 'https://leetcode.com/problems/two-sum/',
                'platform' => 'leetcode',
                'description' => 'Dado un arreglo, encuentra dos números que sumen el objetivo.',
                'difficulty' => 'easy',
                'rating' => null,
                'patterns' => [[
                    'id' => 1,
                    'pattern_name' => 'HashMap / HashSet',
                    'slug' => 'hashmap-hashset',
                    'tier' => 1,
                    'track' => 'both',
                    'description' => 'Guardar datos para encontrarlos al instante...',
                    'sort_order' => 0,
                    'created_at' => '2026-09-01T10:00:00.000000Z',
                    'updated_at' => '2026-09-01T10:00:00.000000Z',
                ]],
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
            ]],
            'links' => ['first' => 'http://127.0.0.1:8000/api/admin/problems?page=1', 'last' => 'http://127.0.0.1:8000/api/admin/problems?page=1', 'prev' => null, 'next' => null],
            'meta' => [
                'current_page' => 1,
                'from' => 1,
                'last_page' => 1,
                'links' => [
                    ['url' => null, 'label' => '&laquo; Previous', 'page' => null, 'active' => false],
                    ['url' => 'http://127.0.0.1:8000/api/admin/problems?page=1', 'label' => '1', 'page' => 1, 'active' => true],
                    ['url' => null, 'label' => 'Next &raquo;', 'page' => null, 'active' => false],
                ],
                'path' => 'http://127.0.0.1:8000/api/admin/problems',
                'per_page' => 20,
                'to' => 1,
                'total' => 1,
            ],
            'message' => 'Problemas obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    #[ScrambleResponse(
        status: 403,
        description: 'La cuenta no puede acceder: rol incorrecto, desactivada o correo sin confirmar.',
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
        $filters = $request->validated();

        $problems = Problem::query()
            ->with('patterns')
            ->when($filters['problem_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(title) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['difficulty'] ?? null, fn ($query, $difficulty) => $query->where('difficulty', $difficulty))
            ->when($filters['pattern'] ?? null, fn ($query, $pattern) => $query->inPattern((string) $pattern))
            ->orderBy('title')
            ->paginate(20)
            ->appends($request->only(['problem_name', 'difficulty', 'pattern']));

        return ProblemResource::collection($problems)
            ->additional(['message' => 'Problemas obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Crear problema',
        description: 'Crea un problema vinculado a patrones; el slug sale del título. Un link de LeetCode, Codeforces, AtCoder o CSES fija plataforma e id (se guarda en forma canónica); otro sitio queda como `other`. Los reportes externos previos pasan a este problema.'
    )]
    #[BodyParameter('problem_name', 'Título del problema (único).', required: true, example: 'Jump Game VI')]
    #[BodyParameter('pattern_ids', 'IDs de los patrones a los que se vincula el problema.', required: true, type: 'list<int>', example: [6, 3])]
    #[BodyParameter('url', 'Enlace al problema. Un problema de una plataforma reconocida solo puede estar una vez en el catálogo.', required: false, example: 'https://leetcode.com/problems/jump-game-vi/')]
    #[BodyParameter('description', 'Descripción del problema.', required: false, example: 'Maximizar el puntaje al saltar entre posiciones de un arreglo.')]
    #[BodyParameter('difficulty', 'Dificultad: easy, medium o hard.', required: false, example: 'medium')]
    #[BodyParameter('rating', 'Rating propio del juez (Codeforces o la estimación de AtCoder Problems), de 0 a 4000.', required: false, example: 1600)]
    #[ScrambleResponse(
        status: 201,
        description: 'Problema creado y vinculado.',
        examples: [new Example([
            'message' => 'Problema creado y vinculado correctamente.',
            'data' => [
                'id' => 276,
                'problem_name' => 'Jump Game VI',
                'slug' => 'jump-game-vi',
                'url' => 'https://leetcode.com/problems/jump-game-vi/',
                'platform' => 'leetcode',
                'description' => 'Maximizar el puntaje al saltar entre posiciones de un arreglo.',
                'difficulty' => 'medium',
                'rating' => null,
                'patterns' => [[
                    'id' => 22,
                    'pattern_name' => '1-D DP',
                    'slug' => '1-d-dp',
                    'tier' => 2,
                    'track' => 'both',
                    'description' => 'Programación dinámica con un solo índice...',
                    'sort_order' => 12,
                    'created_at' => '2026-09-01T10:00:00.000000Z',
                    'updated_at' => '2026-09-01T10:00:00.000000Z',
                ], [
                    'id' => 3,
                    'pattern_name' => 'Sliding Window',
                    'slug' => 'sliding-window',
                    'tier' => 1,
                    'track' => 'both',
                    'description' => 'Revisar un tramo continuo de una lista o texto...',
                    'sort_order' => 2,
                    'created_at' => '2026-09-01T10:00:00.000000Z',
                    'updated_at' => '2026-09-01T10:00:00.000000Z',
                ]],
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
        description: 'Datos inválidos (título o problema duplicado, dificultad inválida o patrón inexistente).',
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
        $problem = DB::transaction(function () use ($request): Problem {
            $problem = Problem::create($request->modelAttributes());

            $problem->patterns()->attach($request->validated('pattern_ids'));

            return $problem;
        });

        return (new ProblemResource($problem->load('patterns')))
            ->additional([
                'message' => 'Problema creado y vinculado correctamente.',
            ])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[Endpoint(
        title: 'Ver problema',
        description: 'Detalle de un problema por ID o slug, con sus patrones.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', type: 'string', example: 'two-sum')]
    #[ScrambleResponse(
        status: 200,
        description: 'Detalle del problema.',
        examples: [new Example([
            'message' => 'Problema obtenido correctamente.',
            'data' => [
                'id' => 1,
                'problem_name' => 'Two Sum',
                'slug' => 'two-sum',
                'url' => 'https://leetcode.com/problems/two-sum/',
                'platform' => 'leetcode',
                'description' => 'Dado un arreglo, encuentra dos números que sumen el objetivo.',
                'difficulty' => 'easy',
                'rating' => null,
                'patterns' => [['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1, 'track' => 'both', 'description' => 'Guardar datos para encontrarlos al instante...', 'sort_order' => 0, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-05T00:00:00.000000Z',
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
    #[WithRelations(ProblemResource::class, ['patterns'])]
    public function show(Problem $problem): JsonResponse
    {
        return (new ProblemResource($problem->load('patterns')))
            ->additional([
                'message' => 'Problema obtenido correctamente.',
            ])
            ->response();
    }

    #[Endpoint(
        title: 'Actualizar problema',
        description: 'Actualización parcial (PATCH); si cambia el título, se re-deriva el slug, y si cambia el link, la plataforma y el id del problema.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', type: 'string', example: 1)]
    #[BodyParameter('problem_name', 'Nuevo título.', required: false, example: 'Two Sum II')]
    #[BodyParameter('url', 'Nuevo enlace.', required: false)]
    #[BodyParameter('description', 'Nueva descripción.', required: false)]
    #[BodyParameter('difficulty', 'Nueva dificultad: easy, medium o hard.', required: false, example: 'medium')]
    #[BodyParameter('rating', 'Nuevo rating del juez, de 0 a 4000, o null para quitarlo.', required: false, example: 1600)]
    #[ScrambleResponse(
        status: 200,
        description: 'Problema actualizado.',
        examples: [new Example([
            'message' => 'Problema actualizado correctamente.',
            'data' => [
                'id' => 1,
                'problem_name' => 'Two Sum II',
                'slug' => 'two-sum-ii',
                'url' => 'https://leetcode.com/problems/two-sum/',
                'platform' => 'leetcode',
                'description' => 'Dado un arreglo, encuentra dos números que sumen el objetivo.',
                'difficulty' => 'medium',
                'rating' => null,
                'patterns' => [['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1, 'track' => 'both', 'description' => 'Guardar datos para encontrarlos al instante...', 'sort_order' => 0, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
                'created_at' => '2026-09-05T00:00:00.000000Z',
                'updated_at' => '2026-09-29T00:00:00.000000Z',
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
            'errors' => ['difficulty' => ['La dificultad debe ser easy, medium o hard.']],
        ], 'Error de validación')]
    )]
    #[WithRelations(ProblemResource::class, ['patterns'])]
    public function update(UpdateProblemRequest $request, Problem $problem): JsonResponse
    {
        // A new link may adopt outside reports (the model does it): both commit together or not at all.
        DB::transaction(fn () => $problem->update($request->modelAttributes()));

        return (new ProblemResource($problem->load('patterns')))
            ->additional([
                'message' => 'Problema actualizado correctamente.',
            ])
            ->response();
    }

    #[Endpoint(
        title: 'Eliminar problema',
        description: 'Elimina el problema junto con sus vínculos con patrones. Si algún usuario ya reportó intentos sobre él, no se elimina: sus reportes son historial de aprendizaje.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', type: 'string', example: 20)]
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
    #[ScrambleResponse(
        status: 409,
        description: 'Hay reportes de usuarios sobre el problema; se conservan como su historial y no se eliminó nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/resource-in-use',
            'title' => 'Recurso en uso',
            'status' => 409,
            'detail' => 'No se puede eliminar el problema porque tiene reportes de usuarios; se conservan como su historial.',
        ], 'Con reportes')]
    )]
    public function destroy(Problem $problem, DeleteCatalogEntry $deleteEntry): JsonResponse
    {
        $deleteEntry->handle($problem);

        return response()->json(['message' => 'Problema eliminado correctamente.']);
    }
}
