<?php

namespace App\Support;

/**
 * Petits outils géographiques. Rappel : GeoJSON et Redis GEO utilisent l'ordre
 * LONGITUDE puis LATITUDE (alors que les cartes parlent souvent de lat, lng).
 */
final class Geo
{
    /** Distance à vol d'oiseau (formule de Haversine), en kilomètres. */
    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371.0088;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** Point GeoJSON : [longitude, latitude]. */
    public static function point(float $lng, float $lat): array
    {
        return ['type' => 'Point', 'coordinates' => [$lng, $lat]];
    }

    /** Construit {label, location: Point} à partir de {label, lat, lng}. */
    public static function place(string $label, float $lat, float $lng): array
    {
        return ['label' => $label, 'location' => self::point($lng, $lat)];
    }
}
