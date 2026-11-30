<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Request;

/**
 * Violation d'une règle métier (ex : "ce conducteur n'est plus disponible").
 * Laravel appelle automatiquement render() : on renvoie du JSON pour les appels
 * JavaScript (fetch) et un message flash pour les formulaires classiques.
 */
class BusinessRuleException extends Exception
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }

    public function render(Request $request)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage()], $this->status);
        }

        return back()->with('error', $this->getMessage());
    }

    /** true = exception "normale", inutile de la consigner dans les logs. */
    public function report(): bool
    {
        return true;
    }
}
