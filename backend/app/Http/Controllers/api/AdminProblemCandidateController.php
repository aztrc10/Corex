<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveProblemCandidateRequest;
use App\Http\Resources\ProblemCandidateResource;
use App\Http\Resources\ProblemResource;
use App\Models\ExternalProblem;
use App\Services\Catalog\ApproveProblemCandidate;
use App\Services\Catalog\ProblemCandidates;
use App\Services\Catalog\RejectProblemCandidate;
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

#[Group('Admin · Problem candidates', 'Problemas de LeetCode, Codeforces, AtCoder o CSES que varios usuarios reportaron desde fuera del catálogo. Requiere rol admin activo.')]
class AdminProblemCandidateController extends Controller
{
    #[Endpoint(
        title: 'Listar candidatos',
        description: 'Problemas externos reportados por al menos N usuarios distintos, verificados y activos (`COREX_CANDIDATE_MIN_REPORTERS`, 3 por defecto), del más reportado al menos, con nombre sugerido y votos por patrón.'
    )]
    #[QueryParameter('page', 'Número de página.', required: false, type: 'int', example: 1)]
    #[ScrambleResponse(
        status: 200,
        description: 'Candidatos pendientes.',
        examples: [new Example([
            'data' => [[
                'id' => 7,
                'platform' => 'codeforces',
                'external_id' => '1850A',
                'url' => 'https://codeforces.com/problemset/problem/1850/A',
                'suggested_name' => 'To My Critics',
                'suggested_rating' => 800,
                'reporters' => 4,
                'votes' => [
                    ['pattern' => ['id' => 15, 'pattern_name' => 'Greedy', 'slug' => 'greedy', 'tier' => 2], 'votes' => 3],
                    ['pattern' => ['id' => 2, 'pattern_name' => 'Two Pointers', 'slug' => 'two-pointers', 'tier' => 1], 'votes' => 1],
                ],
                'first_reported_at' => '2026-09-20T18:04:00.000000Z',
                'last_reported_at' => '2026-09-27T21:40:00.000000Z',
            ]],
            'links' => ['first' => 'http://127.0.0.1:8000/api/admin/problem-candidates?page=1', 'last' => 'http://127.0.0.1:8000/api/admin/problem-candidates?page=1', 'prev' => null, 'next' => null],
            'meta' => [
                'current_page' => 1,
                'from' => 1,
                'last_page' => 1,
                'links' => [
                    ['url' => null, 'label' => '&laquo; Previous', 'page' => null, 'active' => false],
                    ['url' => 'http://127.0.0.1:8000/api/admin/problem-candidates?page=1', 'label' => '1', 'page' => 1, 'active' => true],
                    ['url' => null, 'label' => 'Next &raquo;', 'page' => null, 'active' => false],
                ],
                'path' => 'http://127.0.0.1:8000/api/admin/problem-candidates',
                'per_page' => 20,
                'to' => 1,
                'total' => 1,
            ],
            'message' => 'Candidatos obtenidos correctamente.',
        ], 'Listado paginado')]
    )]
    public function index(ProblemCandidates $candidates): AnonymousResourceCollection
    {
        return ProblemCandidateResource::collection($candidates->paginate())
            ->additional(['message' => 'Candidatos obtenidos correctamente.']);
    }

    #[Endpoint(
        title: 'Aprobar candidato',
        description: 'Agrega el candidato al catálogo con el título, la dificultad y los patrones que elija el admin; plataforma, id y link salen del candidato. Sus reportes pasan al nuevo problema.'
    )]
    #[PathParameter('candidate', 'ID del candidato.', type: 'integer', example: 7)]
    #[BodyParameter('problem_name', 'Título del problema en el catálogo.', required: true, example: 'To My Critics')]
    #[BodyParameter('description', 'Descripción corta.', required: false)]
    #[BodyParameter('difficulty', 'easy, medium o hard.', required: false, example: 'easy')]
    #[BodyParameter('rating', 'Rating del juez, de 0 a 4000 (parte de la mediana que reportaron los usuarios).', required: false, example: 800)]
    #[BodyParameter('pattern_ids', 'IDs de los patrones a vincular (al menos uno).', required: true, example: [15])]
    #[ScrambleResponse(
        status: 201,
        description: 'Candidato aprobado y agregado al catálogo.',
        examples: [new Example([
            'message' => 'Candidato aprobado y agregado al catálogo.',
            'data' => [
                'id' => 42,
                'problem_name' => 'To My Critics',
                'slug' => 'to-my-critics',
                'url' => 'https://codeforces.com/problemset/problem/1850/A',
                'platform' => 'codeforces',
                'description' => null,
                'difficulty' => 'easy',
                'rating' => null,
                'patterns' => [['id' => 15, 'pattern_name' => 'Greedy', 'slug' => 'greedy', 'tier' => 2, 'track' => 'both', 'description' => 'En cada paso, tomar la opción que parece mejor en ese momento...', 'sort_order' => 4, 'created_at' => '2026-09-01T10:00:00.000000Z', 'updated_at' => '2026-09-01T10:00:00.000000Z']],
                'created_at' => '2026-09-28T10:00:00.000000Z',
                'updated_at' => '2026-09-28T10:00:00.000000Z',
            ],
        ], 'Aprobado')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Candidato inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found',
            'title' => 'Recurso no encontrado',
            'status' => 404,
            'detail' => 'El candidato solicitado no existe.',
        ], 'No encontrado')]
    )]
    #[ScrambleResponse(
        status: 409,
        description: 'El candidato ya fue revisado, u otra solicitud guardó el mismo problema al mismo tiempo; no se guardó nada.',
        mediaType: 'application/problem+json',
        examples: [
            new Example([
                'type' => 'https://corex.app/problems/candidate-already-reviewed',
                'title' => 'Candidato ya revisado',
                'status' => 409,
                'detail' => 'Este candidato ya fue aprobado o rechazado.',
            ], 'Ya revisado'),
            new Example([
                'type' => 'https://corex.app/problems/conflict',
                'title' => 'Conflicto',
                'status' => 409,
                'detail' => 'El recurso entra en conflicto con uno existente. Revisa los datos e inténtalo de nuevo.',
            ], 'Escritura simultánea'),
        ]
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
            'errors' => ['pattern_ids' => ['Debes vincular el problema al menos a un patrón.']],
        ], 'Error de validación')]
    )]
    #[WithRelations(ProblemResource::class, ['patterns'])]
    public function approve(ApproveProblemCandidateRequest $request, ExternalProblem $candidate, ApproveProblemCandidate $approve): JsonResponse
    {
        $problem = $approve->handle($candidate, $request->modelAttributes(), $request->patternIds());

        return (new ProblemResource($problem->load('patterns')))
            ->additional(['message' => 'Candidato aprobado y agregado al catálogo.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[Endpoint(
        title: 'Rechazar candidato',
        description: 'Saca al candidato de la bandeja; sus reportes se conservan como historial. Si un admin crea después ese problema, el candidato queda aprobado y los reportes pasan a él.'
    )]
    #[PathParameter('candidate', 'ID del candidato.', type: 'integer', example: 7)]
    #[ScrambleResponse(
        status: 200,
        description: 'Candidato rechazado.',
        examples: [new Example(['message' => 'Candidato rechazado.'], 'Rechazado')]
    )]
    #[ScrambleResponse(
        status: 404,
        description: 'Candidato inexistente.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/not-found',
            'title' => 'Recurso no encontrado',
            'status' => 404,
            'detail' => 'El candidato solicitado no existe.',
        ], 'No encontrado')]
    )]
    #[ScrambleResponse(
        status: 409,
        description: 'El candidato ya fue revisado; no se cambió nada.',
        mediaType: 'application/problem+json',
        examples: [new Example([
            'type' => 'https://corex.app/problems/candidate-already-reviewed',
            'title' => 'Candidato ya revisado',
            'status' => 409,
            'detail' => 'Este candidato ya fue aprobado o rechazado.',
        ], 'Ya revisado')]
    )]
    public function reject(ExternalProblem $candidate, RejectProblemCandidate $reject): JsonResponse
    {
        $reject->handle($candidate);

        return response()->json(['message' => 'Candidato rechazado.']);
    }
}
