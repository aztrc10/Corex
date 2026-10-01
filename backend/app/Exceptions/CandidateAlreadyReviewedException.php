<?php

namespace App\Exceptions;

use Illuminate\Http\Response;

/**
 * Another admin approved or rejected the candidate first.
 */
class CandidateAlreadyReviewedException extends ProblemException
{
    public function __construct()
    {
        parent::__construct(Response::HTTP_CONFLICT);
    }

    protected function type(): string
    {
        return 'candidate-already-reviewed';
    }

    protected function title(): string
    {
        return 'Candidato ya revisado';
    }

    protected function detail(): string
    {
        return 'Este candidato ya fue aprobado o rechazado.';
    }
}
