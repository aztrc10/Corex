<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Ensure the authenticated user is active and holds one of the given roles, else answer 403
     * problem+json. A deactivated account is refused first, whatever its role.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            return response()->json([
                'type' => 'https://corex.app/problems/account-inactive',
                'title' => 'Cuenta desactivada',
                'status' => 403,
                'detail' => 'Tu cuenta está desactivada. Contacta a un administrador.',
            ], Response::HTTP_FORBIDDEN, ['Content-Type' => 'application/problem+json']);
        }

        if (! $user || ! array_any($roles, fn (string $role): bool => $user->hasRole($role))) {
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
