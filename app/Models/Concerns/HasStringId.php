<?php

namespace App\Models\Concerns;

/**
 * Dans MotoTaxi, toutes les références entre collections (client_id, driver_id,
 * trip_id...) sont stockées sous forme de CHAÎNE (le texte de l'_id MongoDB).
 * sid() renvoie donc toujours l'identifiant du document sous forme de texte.
 */
trait HasStringId
{
    public function sid(): string
    {
        return (string) $this->getKey();
    }
}
