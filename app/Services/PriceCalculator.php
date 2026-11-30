<?php

namespace App\Services;

use App\Support\Geo;

/**
 * Estimation du prix d'une course (FCFA) :
 *   distance à vol d'oiseau x coefficient routier x prix par km,
 *   avec un minimum de course, arrondi au multiple de "round_to" supérieur.
 * Les valeurs viennent de config/mototaxi.php (modifiables dans .env).
 */
class PriceCalculator
{
    public function __construct(private ?array $settings = null)
    {
    }

    public function estimate(float $fromLat, float $fromLng, float $toLat, float $toLng): int
    {
        $c = $this->settings ?? config('mototaxi.pricing');

        $km = Geo::distanceKm($fromLat, $fromLng, $toLat, $toLng) * $c['road_factor'];
        $raw = max($c['min_fare'], $km * $c['per_km']);
        $step = max(1, $c['round_to']);

        return (int) (ceil($raw / $step) * $step);
    }
}
