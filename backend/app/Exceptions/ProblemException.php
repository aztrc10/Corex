<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * An error this API raises on purpose, which renders itself as a problem detail.
 *
 * Laravel calls render() automatically, so these never need a branch in bootstrap/app.php. Extending
 * HttpException also keeps them out of the logs: an expected 401 or 403 is not an incident.
 */
abstract class ProblemException extends HttpException
{
    /**
     * Type of the problem, relative to the Problem namespace.
     */
    abstract protected function type(): string;

    /**
     * Summary of the problem type. The same for every occurrence (RFC 9457, section 3.1.3).
     */
    abstract protected function title(): string;

    /**
     * Explanation of this occurrence (RFC 9457, section 3.1.4).
     */
    abstract protected function detail(): string;

    /**
     * Members specific to this problem type (RFC 9457, section 3.2).
     *
     * @return array<string, mixed>
     */
    protected function extensions(): array
    {
        return [];
    }

    public function render(Request $request): JsonResponse
    {
        return Problem::response(
            $this->type(),
            $this->title(),
            $this->getStatusCode(),
            $this->detail(),
            $this->extensions(),
        );
    }
}
