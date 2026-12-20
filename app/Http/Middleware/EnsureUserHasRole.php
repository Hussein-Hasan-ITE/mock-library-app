<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the request through only if the logged-in user has the given role.
 *
 * Used in routes/api.php as 'role:owner' or 'role:borrower'. It always runs
 * after 'auth:sanctum', so $request->user() is never null here.
 * The frontend hiding a button is NOT security; this check is.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($request->user()?->role->value !== $role) {
            // Rendered as {"message": "..."} with status 403 by bootstrap/app.php.
            throw new AccessDeniedHttpException(__('messages.forbidden'));
        }

        return $next($request);
    }
}
