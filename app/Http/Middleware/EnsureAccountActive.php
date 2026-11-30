<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * EF31 : un compte suspendu perd l'accès IMMÉDIATEMENT (même s'il est déjà connecté).
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Votre compte est suspendu.'], 401);
            }

            return redirect()->route('login')->with('error', 'Votre compte est suspendu. Contactez l\'administrateur.');
        }

        return $next($request);
    }
}
