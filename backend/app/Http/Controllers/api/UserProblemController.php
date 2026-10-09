<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\ProblemLookupRequest;
use App\Http\Requests\User\UserProblemRequest;
use App\Http\Resources\ProblemLookupResource;
use App\Http\Resources\ProblemResource;
use App\Models\Problem;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\PathParameter;
use Dedoc\Scramble\Attributes\QueryParameter;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;

#[Group('Problems', 'Detalle de problemas del catálogo para el usuario.')]
class UserProblemController extends Controller
{
    #[Endpoint(
        title: 'Listar problemas',
        description: 'Catálogo paginado, filtrable por título, dificultad, patrón y plataforma. Un candidato aparece aquí cuando el admin lo aprueba.'
    )]
    #[QueryParameter('problem_name', 'Filtra por título (parcial, insensible a mayúsculas).', required: false, example: 'two')]
    #[QueryParameter('difficulty', 'Filtra por dificultad: easy, medium o hard.', required: false, example: 'easy')]
    #[QueryParameter('pattern', 'Filtra por patrón vinculado (ID o slug).', required: false, example: 'hashmap-hashset')]
    #[QueryParameter('platform', 'Filtra por plataforma: leetcode, codeforces, atcoder, cses u other (otro sitio).', required: false, example: 'codeforces')]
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
            'links' => ['first' => 'http://127.0.0.1:8000/api/user/problems?page=1', 'last' => 'http://127.0.0.1:8000/api/user/problems?page=1', 'prev' => null, 'next' => null],
            'meta' => [
                'current_page' => 1,
                'from' => 1,
                'last_page' => 1,
                'links' => [
                    ['url' => null, 'label' => '&laquo; Previous', 'page' => null, 'active' => false],
                    ['url' => 'http://127.0.0.1:8000/api/user/problems?page=1', 'label' => '1', 'page' => 1, 'active' => true],
                    ['url' => null, 'label' => 'Next &raquo;', 'page' => null, 'active' => false],
                ],
                'path' => 'http://127.0.0.1:8000/api/user/problems',
                'per_page' => 20,
                'to' => 1,
                'total' => 1,
            ],
            'message' => 'Problemas obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    public function index(UserProblemRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $problems = Problem::query()
            ->with('patterns')
            ->when($filters['problem_name'] ?? null, fn ($query, $name) => $query->whereRaw('LOWER(title) LIKE ?', ['%'.Str::lower($name).'%']))
            ->when($filters['difficulty'] ?? null, fn ($query, $difficulty) => $query->where('difficulty', $difficulty))
            ->when($filters['pattern'] ?? null, fn ($query, $pattern) => $query->inPattern((string) $pattern))
            ->when($filters['platform'] ?? null, fn ($query, $platform) => $query->where('platform', $platform))
            ->orderBy('title')
            ->paginate(20)
            ->appends($request->only(['problem_name', 'difficulty', 'pattern', 'platform']));

        return ProblemResource::collection($problems)
            ->additional(['message' => 'Problemas obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Reconocer un link',
        description: 'Reconoce un link de LeetCode, Codeforces, AtCoder o CSES. Devuelve el link canónico (nunca el pegado), un nombre sugerido y, si ya está en el catálogo, ese problema con sus patrones.'
    )]
    #[QueryParameter('url', 'Link del problema.', required: true, example: 'https://codeforces.com/contest/1850/problem/A')]
    #[ScrambleResponse(status: 200, description: 'Link reconocido.', examples: [
        new Example([
            'message' => 'Link reconocido.',
            'data' => [
                'platform' => 'codeforces',
                'external_id' => '1850A',
                'url' => 'https://codeforces.com/problemset/problem/1850/A',
                'suggested_name' => 'Codeforces 1850A',
                'problem' => null,
            ],
        ], 'Fuera del catálogo'),
        new Example([
            'message' => 'Link reconocido.',
            'data' => [
                'platform' => 'leetcode',
                'external_id' => 'two-sum',
                'url' => 'https://leetcode.com/problems/two-sum/',
                'suggested_name' => 'Two Sum',
                'problem' => [
                    'id' => 1,
                    'problem_name' => 'Two Sum',
                    'slug' => 'two-sum',
                    'url' => 'https://leetcode.com/problems/two-sum/',
                    'platform' => 'leetcode',
                    'description' => null,
                    'difficulty' => 'easy',
                    'rating' => null,
                    'patterns' => [['id' => 1, 'pattern_name' => 'HashMap / HashSet', 'slug' => 'hashmap-hashset', 'tier' => 1, 'track' => 'both', 'description' => 'Guardar datos para encontrarlos al instante...', 'sort_order' => 0, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
                    'created_at' => '2026-09-05T00:00:00.000000Z',
                    'updated_at' => '2026-09-05T00:00:00.000000Z',
                ],
            ],
        ], 'Ya en el catálogo'),
    ])]
    #[ScrambleResponse(status: 422, description: 'Link no reconocido.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/validation-error',
        'title' => 'Los datos enviados no son válidos',
        'status' => 422,
        'detail' => 'Revisa los datos enviados e inténtalo de nuevo.',
        'errors' => ['url' => ['Solo se aceptan links de problemas de LeetCode, Codeforces, AtCoder o CSES.']],
    ], 'Link no reconocido')])]
    public function lookup(ProblemLookupRequest $request): JsonResponse
    {
        $identity = $request->identity();

        return (new ProblemLookupResource([
            'identity' => $identity,
            'problem' => Problem::query()->withIdentity($identity)->with('patterns')->first(),
        ]))
            ->additional(['message' => 'Link reconocido.'])
            ->response();
    }

    #[Endpoint(
        title: 'Ver problema',
        description: 'Detalle del problema: link, dificultad, descripción, sus patrones y los prerequisitos de esos patrones.'
    )]
    #[PathParameter('problem', 'ID o slug del problema.', type: 'string', example: 'two-sum')]
    #[ScrambleResponse(status: 200, description: 'Detalle del problema.', examples: [new Example([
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
                'prerequisites' => [],
            ]],
            'created_at' => '2026-09-05T00:00:00.000000Z',
            'updated_at' => '2026-09-05T00:00:00.000000Z',
        ],
    ], 'Detalle')])]
    #[ScrambleResponse(status: 404, description: 'Problema inexistente.', mediaType: 'application/problem+json', examples: [new Example([
        'type' => 'https://corex.app/problems/not-found', 'title' => 'Recurso no encontrado', 'status' => 404, 'detail' => 'El problema solicitado no existe.',
    ], 'No encontrado')])]
    public function show(Problem $problem): JsonResponse
    {
        $problem->load(['patterns.prerequisites']);

        return (new ProblemResource($problem))
            ->additional([
                'message' => 'Problema obtenido correctamente.',
            ])
            ->response();
    }
}
