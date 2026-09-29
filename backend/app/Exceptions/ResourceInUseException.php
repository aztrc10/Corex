<?php

namespace App\Exceptions;

use Illuminate\Http\Response;
use Throwable;

/**
 * The record cannot be deleted because user history still points at it.
 */
class ResourceInUseException extends ProblemException
{
    public function __construct(private readonly string $reason, ?Throwable $previous = null)
    {
        parent::__construct(Response::HTTP_CONFLICT, previous: $previous);
    }

    protected function type(): string
    {
        return 'resource-in-use';
    }

    protected function title(): string
    {
        return 'Recurso en uso';
    }

    protected function detail(): string
    {
        return $this->reason;
    }
}
