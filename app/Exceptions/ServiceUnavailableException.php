<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Throwable;

/**
 * Redis (ou MongoDB) ne répond pas (EF37). L'utilisateur reçoit un message clair,
 * l'erreur technique est écrite dans les logs (storage/logs/laravel.log).
 */
class ServiceUnavailableException extends Exception
{
    public function __construct(string $message = 'Service temporairement indisponible. Réessayez dans un instant.', ?Throwable $previous = null)
    {
        parent::__construct($message, 503, $previous);
    }

    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], 503);
        }

        return back()->with('error', $this->getMessage());
    }
}
