<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protège une route par rôle. Exemple : ->middleware('role:administrateur')
 * Un client qui tente d'ouvrir une page conducteur reçoit une erreur 403.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            abort(403, 'Accès refusé : cette page n\'est pas accessible avec votre rôle.');
        }

        return $next($request);
    }
}
