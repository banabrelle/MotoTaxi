<?php

namespace App\Services;

use App\Models\Driver;
use App\Models\User;
use App\Support\Redis\RedisStore;

/**
 * Q1 : conducteurs LIBRES à proximité (EF09, EF10).
 *
 * 1. GEOSEARCH dans Redis -> conducteurs proches, du plus près au plus loin
 * 2. On garde seulement ceux dont le statut est "available" ET dont last_seen est récent
 *    (une position GEO seule ne prouve pas qu'un conducteur est libre)
 * 3. On charge leurs profils dans MongoDB (conducteur validé, compte actif)
 * 4. On renvoie uniquement les informations autorisées (pas de téléphone avant réservation)
 */
class DriverSearchService
{
    public function __construct(
        private RedisStore $redis,
        private DriverAvailabilityService $availability,
    ) {
    }

    /** @return array<int, array<string,mixed>> */
    public function nearby(float $lng, float $lat, float $radiusKm): array
    {
        $radiusKm = max(0.1, min($radiusKm, (float) config('mototaxi.search.max_radius_km')));

        $hits = $this->redis->geoSearch($lng, $lat, $radiusKm);
        if ($hits === []) {
            return [];
        }

        $ids = array_column($hits, 'id');
        $statuses = $this->redis->getStatuses($ids);
        $lastSeens = $this->redis->getLastSeens($ids);

        $free = array_values(array_filter($hits, fn ($h) =>
            ($statuses[$h['id']] ?? null) === DriverAvailabilityService::AVAILABLE
            && $this->availability->isFresh($lastSeens[$h['id']] ?? null)
        ));

        if ($free === []) {
            return [];
        }

        $drivers = Driver::whereIn('_id', array_column($free, 'id'))
            ->where('verification_status', Driver::VERIF_VALIDATED)
            ->get()
            ->keyBy(fn (Driver $d) => $d->sid());

        $users = User::whereIn('_id', $drivers->pluck('user_id')->all())
            ->where('account_status', User::STATUS_ACTIVE)
            ->get()
            ->keyBy(fn (User $u) => $u->sid());

        $results = [];
        foreach ($free as $hit) {
            $driver = $drivers->get($hit['id']);
            $user = $driver ? $users->get($driver->user_id) : null;
            if (! $driver || ! $user) {
                continue;
            }

            $moto = $driver->motorcycle ?? [];
            $results[] = [
                'driver_id'      => $driver->sid(),
                'name'           => $user->first_name . ' ' . mb_substr((string) $user->last_name, 0, 1) . '.',
                'motorcycle'     => trim(($moto['brand'] ?? '') . ' ' . ($moto['model'] ?? '')),
                'registration'   => $moto['registration'] ?? null,
                'rating_average' => round((float) $driver->rating_average, 1),
                'ratings_count'  => (int) $driver->ratings_count,
                'distance_km'    => round($hit['distance_km'], 2),
                'lat'            => $hit['lat'],
                'lng'            => $hit['lng'],
            ];
        }

        return $results;
    }
}
