<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Driver;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Support\Geo;
use App\Support\Mongo;
use App\Support\Redis\RedisStore;
use Illuminate\Support\Str;

/**
 * Cycle de vie d'une RÉSERVATION (demande d'un client à un conducteur).
 *
 * Création (EF11, EF12, EF17) - ordre conseillé par le document d'agrégats :
 *   1. contrôles (conducteur validé, disponible, position récente, client sans demande active)
 *   2. verrou Redis (SET NX PX + jeton)          -> empêche deux clients de passer en même temps
 *   3. écriture dans MongoDB (statut pending)    -> les index uniques partiels garantissent l'exclusivité
 *   4. statut Redis du conducteur = reserved
 *   5. libération du verrou (compare-and-delete)
 * Si une étape échoue après l'écriture Mongo : compensation (réservation annulée, verrou libéré).
 */
class ReservationService
{
    public function __construct(
        private RedisStore $redis,
        private DriverAvailabilityService $availability,
        private TripService $trips,
        private PriceCalculator $prices,
    ) {
    }

    /**
     * @param array{label:string,lat:float,lng:float} $pickup
     * @param array{label:string,lat:float,lng:float} $destination
     */
    public function create(User $client, string $driverId, array $pickup, array $destination, string $paymentMethod, string $idempotencyKey): Reservation
    {
        $clientId = $client->sid();

        // Idempotence : la même requête rejouée renvoie la réservation déjà créée.
        $existing = Reservation::where('client_id', $clientId)->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $this->expireDue();

        $driver = Driver::find($driverId);
        $driverUser = $driver ? User::find($driver->user_id) : null;
        if (! $driver || ! $driver->isValidated() || ! $driverUser || ! $driverUser->isActive()) {
            throw new BusinessRuleException('Conducteur introuvable ou non disponible.', 404);
        }

        if ($driverUser->sid() === $clientId) {
            throw new BusinessRuleException('Vous ne pouvez pas réserver votre propre moto.', 422);
        }

        if (Reservation::where('client_id', $clientId)->where('is_active', true)->exists()) {
            throw new BusinessRuleException('Vous avez déjà une demande ou une course en cours.', 409);
        }

        $this->assertDriverFree($driverId);

        $token = (string) Str::uuid();
        $ttlMs = (int) config('mototaxi.reservation.lock_ttl_ms');

        if (! $this->redis->acquireLock($driverId, $token, $ttlMs)) {
            throw new BusinessRuleException('Ce conducteur est en cours de réservation par un autre client.', 409);
        }

        $reservation = null;

        try {
            // Re-vérification À L'INTÉRIEUR du verrou (un autre client a pu passer juste avant)
            $this->assertDriverFree($driverId);

            $expirySeconds = (int) config('mototaxi.reservation.expiry_seconds');

            $reservation = Reservation::create([
                'client_id'       => $clientId,
                'driver_id'       => $driverId,
                'status'          => Reservation::PENDING,
                'is_active'       => true,
                'requested_at'    => now(),
                'expires_at'      => now()->addSeconds($expirySeconds),
                'idempotency_key' => $idempotencyKey,
                'trip_id'         => null,
                'pickup'          => Geo::place($pickup['label'], $pickup['lat'], $pickup['lng']),
                'destination'     => Geo::place($destination['label'], $destination['lat'], $destination['lng']),
                'estimated_price' => $this->prices->estimate($pickup['lat'], $pickup['lng'], $destination['lat'], $destination['lng']),
                'payment_method'  => $paymentMethod,
            ]);

            // Le conducteur reste "reserved" jusqu'à sa réponse ou l'expiration de la demande.
            $this->availability->markReserved($driverId, $expirySeconds + 30);

            return $reservation;
        } catch (BusinessRuleException $e) {
            throw $e;
        } catch (\Throwable $e) {
            // Compensation : on n'abandonne pas une réservation à moitié créée.
            if ($reservation && $reservation->exists) {
                Mongo::transition(Reservation::class, $reservation->sid(), [],
                    ['status' => Reservation::CANCELLED, 'is_active' => false]);
            }

            if (Mongo::isDuplicateKey($e)) {
                throw new BusinessRuleException('Ce conducteur vient d\'être réservé ou vous avez déjà une demande active.', 409);
            }

            throw $e;
        } finally {
            $this->redis->releaseLock($driverId, $token);
        }
    }

    /** EF14 : le conducteur accepte -> la COURSE est créée dès l'acceptation. */
    public function accept(Driver $driver, string $reservationId): Trip
    {
        $reservation = $this->ownedPending($driver, $reservationId);

        $ok = Mongo::transition(Reservation::class, $reservationId, [
            ['status', '=', Reservation::PENDING],
            ['expires_at', '>', now()],
        ], ['status' => Reservation::ACCEPTED, 'accepted_at' => now()]);

        if (! $ok) {
            $this->expireOne($reservation);
            throw new BusinessRuleException('Cette demande n\'est plus disponible (expirée ou déjà traitée).', 409);
        }

        try {
            $trip = $this->trips->createFromReservation($reservation->fresh(), $driver);
        } catch (\Throwable $e) {
            // Compensation : la demande redevient "pending" pour pouvoir réessayer.
            Mongo::transition(Reservation::class, $reservationId, [['status', '=', Reservation::ACCEPTED]],
                ['status' => Reservation::PENDING]);
            throw $e;
        }

        Mongo::transition(Reservation::class, $reservationId, [], ['trip_id' => $trip->sid()]);
        $this->availability->keepReserved($driver->sid());   // on enlève le TTL : réservé jusqu'au démarrage

        return $trip;
    }

    /** EF15 : le conducteur refuse. */
    public function reject(Driver $driver, string $reservationId): void
    {
        $this->ownedPending($driver, $reservationId);

        $ok = Mongo::transition(Reservation::class, $reservationId, [['status', '=', Reservation::PENDING]],
            ['status' => Reservation::REJECTED, 'is_active' => false, 'rejected_at' => now()]);

        if (! $ok) {
            throw new BusinessRuleException('Cette demande n\'est plus en attente.', 409);
        }

        $this->availability->restoreAvailable($driver->sid());
    }

    /** EF16 : le client annule sa demande tant qu'elle n'est pas acceptée. (Après acceptation : voir TripService.) */
    public function cancelPending(User $client, string $reservationId): void
    {
        $reservation = Reservation::find($reservationId);
        if (! $reservation || $reservation->client_id !== $client->sid()) {
            throw new BusinessRuleException('Réservation introuvable.', 404);
        }

        $ok = Mongo::transition(Reservation::class, $reservationId, [['status', '=', Reservation::PENDING]],
            ['status' => Reservation::CANCELLED, 'is_active' => false, 'cancelled_at' => now()]);

        if (! $ok) {
            throw new BusinessRuleException('Cette demande n\'est plus en attente : annulez plutôt la course.', 409);
        }

        $this->availability->restoreAvailable($reservation->driver_id);
    }

    /**
     * EF36 : expire les demandes restées sans réponse.
     * Appelée par le planificateur (chaque minute) ET au fil des consultations (au cas où il ne tourne pas).
     *
     * @param array<string,string> $filters ex : ['client_id' => '...'] pour limiter la recherche
     */
    public function expireDue(array $filters = []): int
    {
        $query = Reservation::where('status', Reservation::PENDING)->where('expires_at', '<', now());
        foreach ($filters as $field => $value) {
            $query->where($field, $value);
        }

        $count = 0;
        foreach ($query->limit(100)->get() as $reservation) {
            if ($this->expireOne($reservation)) {
                $count++;
            }
        }

        return $count;
    }

    private function expireOne(Reservation $reservation): bool
    {
        $ok = Mongo::transition(Reservation::class, $reservation->sid(), [
            ['status', '=', Reservation::PENDING],
            ['expires_at', '<', now()],
        ], ['status' => Reservation::EXPIRED, 'is_active' => false]);

        if ($ok) {
            $this->availability->restoreAvailable($reservation->driver_id);
        }

        return $ok;
    }

    private function assertDriverFree(string $driverId): void
    {
        $status = $this->availability->status($driverId);
        $fresh = $this->availability->isFresh($this->availability->lastSeen($driverId));

        if ($status !== DriverAvailabilityService::AVAILABLE || ! $fresh) {
            throw new BusinessRuleException('Ce conducteur n\'est plus disponible.', 409);
        }

        if (Reservation::where('driver_id', $driverId)->where('is_active', true)->exists()) {
            throw new BusinessRuleException('Ce conducteur est déjà réservé.', 409);
        }
    }

    private function ownedPending(Driver $driver, string $reservationId): Reservation
    {
        $reservation = Reservation::find($reservationId);

        if (! $reservation || $reservation->driver_id !== $driver->sid()) {
            throw new BusinessRuleException('Demande introuvable.', 404);
        }

        if ($reservation->status !== Reservation::PENDING) {
            throw new BusinessRuleException('Cette demande n\'est plus en attente.', 409);
        }

        return $reservation;
    }
}
