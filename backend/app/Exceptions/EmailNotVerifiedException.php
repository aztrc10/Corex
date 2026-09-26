<?php

namespace App\Exceptions;

use Illuminate\Http\Response;

class EmailNotVerifiedException extends ProblemException
{
    public function __construct()
    {
        parent::__construct(Response::HTTP_FORBIDDEN);
    }

    protected function type(): string
    {
        return 'email-not-verified';
    }

    protected function title(): string
    {
        return 'Correo sin confirmar';
    }

    protected function detail(): string
    {
        return 'Confirma tu correo antes de continuar. Revisa tu bandeja de entrada.';
    }
}
