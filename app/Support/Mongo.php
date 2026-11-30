<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Outils MongoDB communs aux services.
 */
final class Mongo
{
    /**
     * Mise à jour CONDITIONNELLE et atomique d'un document.
     *
     * Exemple : passer une réservation de "pending" à "accepted" seulement si elle
     * est encore "pending". Si deux requêtes arrivent en même temps, une seule
     * trouvera le document dans l'état attendu : l'autre recevra false.
     * C'est la protection côté MongoDB, en plus du verrou Redis.
     *
     * @param class-string<Model>                      $modelClass
     * @param array<int, array{0:string,1:string,2:mixed}> $where  triplets [champ, opérateur, valeur] ; opérateur 'in' pour whereIn
     * @param array<string,mixed>                      $set    champs à modifier
     * @param array<string,mixed>                      $push   champs tableau auxquels on ajoute un élément
     */
    public static function transition(string $modelClass, string $id, array $where, array $set, array $push = []): bool
    {
        $query = $modelClass::query()->where('_id', $id);

        foreach ($where as [$field, $operator, $value]) {
            $operator === 'in' ? $query->whereIn($field, $value) : $query->where($field, $operator, $value);
        }

        $operations = ['$set' => $set + ['updated_at' => now()]];

        if ($push !== []) {
            $operations['$push'] = $push;
        }

        return $query->toBase()->update($operations) > 0;
    }

    /** Vrai si l'erreur MongoDB est une violation d'index unique (code E11000). */
    public static function isDuplicateKey(\Throwable $e): bool
    {
        return str_contains($e->getMessage(), 'E11000') || str_contains(strtolower($e->getMessage()), 'duplicate key');
    }

    /** Convertit une ligne d'agrégation (tableau ou BSONDocument) en tableau PHP. */
    public static function row(mixed $row): array
    {
        if (is_array($row)) {
            return $row;
        }

        if (is_object($row) && method_exists($row, 'getArrayCopy')) {
            return $row->getArrayCopy();
        }

        return (array) $row;
    }
}
