<?php

namespace App\Exceptions;

use Illuminate\Http\Response;

/**
 * The account exists but was deactivated: it is refused before its role is even considered.
 */
class AccountInactiveException extends ProblemException
{
    public function __construct()
    {
        parent::__construct(Response::HTTP_FORBIDDEN);
    }

    protected function type(): string
    {
        return 'account-inactive';
    }

    protected function title(): string
    {
        return 'Cuenta desactivada';
    }

    protected function detail(): string
    {
        return 'Tu cuenta está desactivada. Contacta a un administrador.';
    }
}
