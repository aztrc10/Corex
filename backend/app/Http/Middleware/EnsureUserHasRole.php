<?php

namespace App\Http\Middleware;

use App\Exceptions\AccountInactiveException;
use App\Exceptions\EmailNotVerifiedException;
use App\Exceptions\ForbiddenException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Ensure the authenticated user is active and holds one of the given roles, else answer 403
     * problem+json. A deactivated account is refused first, whatever its role, then an unverified one.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            throw new AccountInactiveException;
        }

        if ($user && ! $user->hasVerifiedEmail()) {
            throw new EmailNotVerifiedException;
        }

        if (! $user || ! array_any($roles, fn (string $role): bool => $user->hasRole($role))) {
            throw new ForbiddenException;
        }

        return $next($request);
    }
}
