<?php

namespace App\Support\Redis;

/**
 * CATALOGUE DES CLÉS REDIS (un seul endroit, pour ne jamais se tromper de nom).
 *
 * | Clé                    | Type   | Contenu                              | Durée de vie                    |
 * |------------------------|--------|--------------------------------------|---------------------------------|
 * | drivers:geo            | GEO    | position de chaque conducteur        | nettoyée par mototaxi:clean-... |
 * | driver:{id}:status     | STRING | offline|available|reserved|busy      | TTL seulement pour "reserved"   |
 * | driver:{id}:last_seen  | STRING | timestamp de la dernière position    | 120 s (config)                  |
 * | lock:driver:{id}       | STRING | jeton de réservation (SET NX PX)     | 10 s (config)                   |
 * | trip:{id}:temporary    | HASH   | données transitoires (réservé)       | TTL obligatoire                 |
 *
 * {id} = identifiant MongoDB (chaîne) du document "drivers".
 */
final class RedisKeys
{
    public const GEO = 'drivers:geo';

    public static function status(string $driverId): string
    {
        return "driver:{$driverId}:status";
    }

    public static function lastSeen(string $driverId): string
    {
        return "driver:{$driverId}:last_seen";
    }

    public static function lock(string $driverId): string
    {
        return "lock:driver:{$driverId}";
    }

    public static function tripTemporary(string $tripId): string
    {
        return "trip:{$tripId}:temporary";
    }
}
