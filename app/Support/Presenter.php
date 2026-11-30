<?php

namespace App\Support;

use App\Models\Driver;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;

/**
 * Transforme les documents en tableaux JSON destinés au navigateur.
 * On choisit explicitement les champs exposés (jamais de mot de passe, de jeton ni
 * de donnée personnelle inutile).
 */
final class Presenter
{
    /** {label, location:{coordinates:[lng,lat]}} -> {label, lat, lng} */
    public static function place(?array $place): ?array
    {
        if (! $place) {
            return null;
        }

        return [
            'label' => $place['label'] ?? '',
            'lat'   => $place['location']['coordinates'][1] ?? null,
            'lng'   => $place['location']['coordinates'][0] ?? null,
        ];
    }

    /** Demande vue par le CLIENT. */
    public static function reservationForClient(Reservation $r, ?Driver $driver, ?User $driverUser): array
    {
        $moto = $driver?->motorcycle ?? [];

        return [
            'id'             => $r->sid(),
            'status'         => $r->status,
            'expires_at'     => $r->expires_at?->toIso8601String(),
            'seconds_left'   => $r->expires_at ? max(0, now()->diffInSeconds($r->expires_at, false)) : 0,
            'estimated_price' => $r->estimated_price,
            'pickup'         => self::place($r->pickup),
            'destination'    => self::place($r->destination),
            'driver'         => [
                'name'         => $driverUser?->fullName(),
                'motorcycle'   => trim(($moto['brand'] ?? '') . ' ' . ($moto['model'] ?? '')),
                'registration' => $moto['registration'] ?? null,
            ],
        ];
    }

    /** Demande vue par le CONDUCTEUR (le téléphone du client n'est donné qu'après acceptation, via la course). */
    public static function reservationForDriver(Reservation $r, ?User $client): array
    {
        return [
            'id'              => $r->sid(),
            'status'          => $r->status,
            'expires_at'      => $r->expires_at?->toIso8601String(),
            'seconds_left'    => $r->expires_at ? max(0, now()->diffInSeconds($r->expires_at, false)) : 0,
            'estimated_price' => $r->estimated_price,
            'payment_method'  => $r->payment_method,
            'pickup'          => self::place($r->pickup),
            'destination'     => self::place($r->destination),
            'client_name'     => $client?->fullName(),
        ];
    }

    /** Course vue par le client ($viewer = 'client') ou par le conducteur ($viewer = 'driver'). */
    public static function trip(Trip $t, string $viewer): array
    {
        $moto = $t->motorcycle_snapshot ?? [];

        $data = [
            'id'              => $t->sid(),
            'status'          => $t->status,
            'pickup'          => self::place($t->pickup),
            'destination'     => self::place($t->destination),
            'estimated_price' => $t->estimated_price,
            'final_price'     => $t->final_price,
            'payment_method'  => $t->payment_method,
            'payment_status'  => $t->payment_status,
            'requested_at'    => $t->requested_at?->toIso8601String(),
            'started_at'      => $t->started_at?->toIso8601String(),
            'completed_at'    => $t->completed_at?->toIso8601String(),
        ];

        if ($viewer === 'client') {
            $data['driver'] = [
                'name'         => $t->driver_name_snapshot,
                'phone'        => $t->driver_phone_snapshot,
                'motorcycle'   => trim(($moto['brand'] ?? '') . ' ' . ($moto['model'] ?? '')),
                'registration' => $moto['registration'] ?? null,
            ];
        } else {
            $data['client'] = [
                'name'  => $t->client_name_snapshot,
                'phone' => $t->client_phone_snapshot,
            ];
        }

        return $data;
    }
}
