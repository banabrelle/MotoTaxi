<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\ServiceUnavailableException;
use App\Models\Driver;
use App\Support\Redis\RedisKeys;
use App\Support\Redis\RedisStore;
use Illuminate\Support\Facades\Log;

/**
 * Disponibilité et position des conducteurs (tout est dans Redis).
 *
 *   offline  -> available   (le conducteur active sa disponibilité)
 *   available -> reserved   (une demande lui est attribuée)
 *   reserved -> busy        (la course démarre)
 *   reserved/busy -> available (refus, expiration, annulation, fin de course)
 *   available -> offline    (le conducteur se déconnecte)
 */
class DriverAvailabilityService
{
    public const OFFLINE   = 'offline';
    public const AVAILABLE = 'available';
    public const RESERVED  = 'reserved';
    public const BUSY      = 'busy';

    public function __construct(private RedisStore $redis)
    {
    }

    public function status(string $driverId): string
    {
        return $this->redis->getStatuses([$driverId])[$driverId] ?? self::OFFLINE;
    }

    /** Vrai si la dernière position est assez récente (config mototaxi.gps.fresh_seconds). */
    public function isFresh(?string $lastSeen): bool
    {
        return $lastSeen !== null
            && (time() - (int) $lastSeen) <= (int) config('mototaxi.gps.fresh_seconds');
    }

    public function lastSeen(string $driverId): ?string
    {
        return $this->redis->getLastSeens([$driverId])[$driverId] ?? null;
    }

    /** EF06 : le conducteur active sa disponibilité. */
    public function goAvailable(Driver $driver): void
    {
        if (! $driver->isValidated()) {
            throw new BusinessRuleException('Votre profil conducteur doit d\'abord être validé par l\'administrateur.', 403);
        }

        $id = $driver->sid();
        $current = $this->status($id);

        if ($current === self::RESERVED || $current === self::BUSY) {
            throw new BusinessRuleException('Vous avez une demande ou une course en cours.', 409);
        }

        $this->redis->setStatus($id, self::AVAILABLE);
        $this->redis->setLastSeen($id, time(), (int) config('mototaxi.gps.last_seen_ttl'));
    }

    /** Le conducteur se met hors ligne : il disparaît de la recherche. */
    public function goOffline(Driver $driver): void
    {
        $id = $driver->sid();
        $current = $this->status($id);

        if ($current === self::RESERVED || $current === self::BUSY) {
            throw new BusinessRuleException('Terminez ou traitez votre demande en cours avant de vous mettre hors ligne.', 409);
        }

        $this->redis->setStatus($id, self::OFFLINE);
        $this->redis->geoRemove($id);
        $this->redis->deleteKeys(RedisKeys::lastSeen($id));
    }

    /** EF07 / EF08 : enregistre la dernière position connue (GEOADD + last_seen). */
    public function updateLocation(Driver $driver, float $lng, float $lat): void
    {
        $id = $driver->sid();

        if ($this->status($id) === self::OFFLINE) {
            throw new BusinessRuleException('Activez votre disponibilité avant d\'envoyer votre position.', 409);
        }

        $this->redis->geoAdd($id, $lng, $lat);
        $this->redis->setLastSeen($id, time(), (int) config('mototaxi.gps.last_seen_ttl'));
    }

    /** Attribution : STRICT (si Redis échoue, la réservation est annulée par compensation). */
    public function markReserved(string $driverId, ?int $ttlSeconds = null): void
    {
        $this->redis->setStatus($driverId, self::RESERVED, $ttlSeconds);
    }

    /** Tous les changements suivants sont TOLÉRANTS : l'état durable est dans MongoDB, la commande de réconciliation corrige Redis. */
    public function keepReserved(string $driverId): void
    {
        $this->safely(fn () => $this->redis->setStatus($driverId, self::RESERVED));
    }

    public function markBusy(string $driverId): void
    {
        $this->safely(fn () => $this->redis->setStatus($driverId, self::BUSY));
    }

    /** reserved/busy -> available (sans toucher aux conducteurs hors ligne). */
    public function restoreAvailable(string $driverId): void
    {
        $this->safely(function () use ($driverId) {
            $current = $this->status($driverId);
            if ($current === self::RESERVED || $current === self::BUSY) {
                $this->redis->setStatus($driverId, self::AVAILABLE);
            }
        });
    }

    private function safely(callable $callback): void
    {
        try {
            $callback();
        } catch (ServiceUnavailableException $e) {
            Log::warning('Redis indisponible : état conducteur à réconcilier (' . $e->getMessage() . ')');
        }
    }
}
