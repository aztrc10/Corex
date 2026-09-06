<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Ensure the authenticated user holds the required role, else answer 403 problem+json.
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if (! $request->user() || ! $request->user()->hasRole($role)) {
            return response()->json([
                'type' => 'https://corex.app/problems/forbidden',
                'title' => 'Acceso denegado',
                'status' => 403,
                'detail' => 'No tienes permisos para acceder a este recurso.',
            ], Response::HTTP_FORBIDDEN, ['Content-Type' => 'application/problem+json']);
        }

        return $next($request);
    }
}
