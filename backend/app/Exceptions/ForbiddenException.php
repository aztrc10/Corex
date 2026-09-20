<?php

namespace App\Exceptions;

use Illuminate\Http\Response;

/**
 * The account is active but does not hold the role the zone requires.
 */
class ForbiddenException extends ProblemException
{
    public function __construct()
    {
        parent::__construct(Response::HTTP_FORBIDDEN);
    }

    protected function type(): string
    {
        return 'forbidden';
    }

    protected function title(): string
    {
        return 'Acceso denegado';
    }

    protected function detail(): string
    {
        return 'No tienes permisos para acceder a este recurso.';
    }
}
