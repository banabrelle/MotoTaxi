<?php

namespace App\Services;

use App\Models\Neighborhood;
use App\Support\Geo;

/**
 * Trouve dans quel quartier se situe un point (requête $geoIntersects sur le polygone,
 * grâce à l'index 2dsphere). Le résultat est une COPIE FIGÉE {code, name, city} qui sera
 * stockée dans la course (Q4 : courses par quartier de départ et d'arrivée).
 */
class NeighborhoodLocator
{
    /** @return array{code:string,name:string,city:string}|null */
    public function snapshot(float $lng, float $lat): ?array
    {
        $hood = Neighborhood::where('polygon', 'geoIntersects', [
            '$geometry' => Geo::point($lng, $lat),
        ])->first();

        if (! $hood) {
            return null;
        }

        return ['code' => $hood->sid(), 'name' => $hood->name, 'city' => $hood->city];
    }
}
