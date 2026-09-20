<?php

namespace App\Exceptions;

use Illuminate\Http\Response;

/**
 * The email does not exist or the password does not match. Both cases answer the same, so the
 * response never reveals which of the two failed.
 */
class InvalidCredentialsException extends ProblemException
{
    public function __construct()
    {
        parent::__construct(Response::HTTP_UNAUTHORIZED);
    }

    protected function type(): string
    {
        return 'invalid-credentials';
    }

    protected function title(): string
    {
        return 'Credenciales inválidas';
    }

    protected function detail(): string
    {
        return 'Las credenciales no son correctas.';
    }
}
