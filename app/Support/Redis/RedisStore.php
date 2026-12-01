<?php

namespace App\Support\Redis;

use App\Exceptions\ServiceUnavailableException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

/**
 * Seul point d'accès à Redis pour toute l'application.
 *
 * Pourquoi des commandes "brutes" (raw) ? Les clients phpredis et predis n'ont pas
 * la même syntaxe pour GEOSEARCH. En envoyant la commande Redis telle quelle,
 * le code fonctionne avec les deux clients, quel que soit celui de ton projet.
 *
 * Toute erreur de connexion est convertie en ServiceUnavailableException (EF37).
 * Les commandes multi-clés doivent respecter les hash slots Redis Cluster.
 */
class RedisStore
{
    /** Libération sécurisée du verrou : on ne supprime que si le jeton est le nôtre (compare-and-delete). */
    private const UNLOCK_LUA = "if redis.call('get', KEYS[1]) == ARGV[1] then return redis.call('del', KEYS[1]) else return 0 end";

    /** Envoie une commande Redis brute et renvoie la réponse. */
    public function raw(array $args): mixed
    {
        $args = array_map(
            fn ($a) => is_float($a) ? sprintf('%.8F', $a) : (string) $a,
            $args
        );

        try {
            $connection = Redis::connection(config('mototaxi.redis_connection', 'default'));

            if (config('database.redis.client', 'phpredis') === 'predis') {
                return $connection->executeRaw($args);
            }

            return $connection->rawCommand(...$args);
        } catch (\Throwable $e) {
            Log::error('Erreur Redis : ' . $e->getMessage(), ['commande' => $args[0] ?? null]);
            throw new ServiceUnavailableException('Le service de localisation est momentanément indisponible. Réessayez dans un instant.', $e);
        }
    }

    public function ping(): bool
    {
        try {
            // PING est sans clé et n'est pas routable par Predis Cluster.
            // GET permet au client de router la commande vers un shard.
            $this->raw(['GET', 'mototaxi:healthcheck:{redis}']);

            return true;
        } catch (ServiceUnavailableException) {
            return false;
        }
    }

    // ------------------------------------------------------------------ GEO

    public function geoAdd(string $driverId, float $lng, float $lat): void
    {
        $this->raw(['GEOADD', RedisKeys::GEO, $lng, $lat, $driverId]);
    }

    public function geoRemove(string $driverId): void
    {
        $this->raw(['ZREM', RedisKeys::GEO, $driverId]);
    }

    /** @return string[] identifiants de tous les conducteurs présents dans l'index GEO */
    public function geoMembers(): array
    {
        return array_map('strval', $this->raw(['ZRANGE', RedisKeys::GEO, 0, -1]) ?: []);
    }

    /**
     * GEOSEARCH autour d'un point, trié du plus proche au plus loin.
     *
     * @return array<int, array{id:string, distance_km:float, lng:float, lat:float}>
     */
    public function geoSearch(float $lng, float $lat, float $radiusKm, int $limit = 50): array
    {
        $rows = $this->geoQuery($lng, $lat, $radiusKm, $limit) ?: [];

        $result = [];
        foreach ($rows as $row) {
            [$member, $distance, $coords] = $row;
            $result[] = [
                'id'          => (string) $member,
                'distance_km' => (float) $distance,
                'lng'         => (float) $coords[0],
                'lat'         => (float) $coords[1],
            ];
        }

        return $result;
    }

    /** true = ce serveur Redis est trop ancien pour GEOSEARCH (< 6.2) : on utilise GEORADIUS. */
    private static bool $useGeoRadius = false;

    /**
     * GEOSEARCH (Redis >= 6.2). Sur un Redis plus ancien (fréquent sous Windows), la commande
     * n'existe pas : on bascule automatiquement sur GEORADIUS, qui renvoie la même réponse.
     */
    private function geoQuery(float $lng, float $lat, float $radiusKm, int $limit): mixed
    {
        // GEORADIUS est utilise car Predis 3.8 refuse GEOSEARCH
        // sur une connexion Redis Cluster.
        return $this->raw([
            'GEORADIUS',
            RedisKeys::GEO,
            $lng,
            $lat,
            $radiusKm,
            'km',
            'WITHCOORD',
            'WITHDIST',
            'ASC',
            'COUNT',
            $limit,
        ]);
    }

    // --------------------------------------------------------- Statut / vue

    public function setStatus(string $driverId, string $status, ?int $ttlSeconds = null): void
    {
        $args = ['SET', RedisKeys::status($driverId), $status];
        if ($ttlSeconds !== null) {
            array_push($args, 'EX', $ttlSeconds);
        }
        $this->raw($args);
    }

    /** @param string[] $driverIds  @return array<string, ?string> statut par conducteur (null = aucune clé) */
    public function getStatuses(array $driverIds): array
    {
        return $this->multiGet($driverIds, fn ($id) => RedisKeys::status($id));
    }

    public function setLastSeen(string $driverId, int $timestamp, int $ttlSeconds): void
    {
        $this->raw(['SET', RedisKeys::lastSeen($driverId), $timestamp, 'EX', $ttlSeconds]);
    }

    /** @param string[] $driverIds  @return array<string, ?string> */
    public function getLastSeens(array $driverIds): array
    {
        return $this->multiGet($driverIds, fn ($id) => RedisKeys::lastSeen($id));
    }

    public function deleteKeys(string ...$keys): void
    {
        // En Redis Cluster, DEL multi-clés échoue avec CROSSSLOT si les clés
        // appartiennent à des slots différents. Une suppression par clé est sûre.
        foreach ($keys as $key) {
            $this->raw(['DEL', $key]);
        }
    }

    // ---------------------------------------------------------------- Verrou

    /** Tente de prendre le verrou du conducteur. true si obtenu, false s'il est déjà pris. */
    public function acquireLock(string $driverId, string $token, int $ttlMs): bool
    {
        $reply = $this->raw(['SET', RedisKeys::lock($driverId), $token, 'NX', 'PX', $ttlMs]);

        return $reply !== null && $reply !== false;
    }

    /** Libère le verrou SEULEMENT si le jeton correspond. Ne lève jamais d'exception (la clé expirera seule). */
    public function releaseLock(string $driverId, string $token): void
    {
        try {
            $this->raw(['EVAL', self::UNLOCK_LUA, 1, RedisKeys::lock($driverId), $token]);
        } catch (ServiceUnavailableException) {
            // Le verrou a un TTL : il disparaîtra tout seul.
        }
    }

    // ----------------------------------------------------------------- Outils

    /** @return array<string, ?string> */
    private function multiGet(array $ids, callable $keyOf): array
    {
        if ($ids === []) {
            return [];
        }

        $ids = array_values(array_unique(array_map('strval', $ids)));
        $out = [];

        // MGET de clés de conducteurs différents peut produire CROSSSLOT.
        // GET clé par clé laisse le client Cluster router chaque commande vers
        // le shard propriétaire. Pour 2 000 conducteurs, une optimisation
        // ultérieure pourra regrouper les clés par hash slot.
        foreach ($ids as $id) {
            $value = $this->raw(['GET', $keyOf($id)]);
            $out[$id] = ($value === false || $value === null) ? null : (string) $value;
        }

        return $out;
    }
}
