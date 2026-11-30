<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Driver;
use App\Models\Reservation;
use App\Models\Trip;
use App\Models\User;
use App\Support\Mongo;

/**
 * Cycle de vie d'une COURSE. Chaque changement de statut est une mise à jour
 * conditionnelle (Mongo::transition) : une transition invalide est impossible,
 * même si deux requêtes arrivent en même temps.
 *
 *   accepted --start--> in_progress --complete--> completed
 *   accepted --cancel--> cancelled      (pas d'annulation après le démarrage)
 */
class TripService
{
    public function __construct(
        private DriverAvailabilityService $availability,
        private NeighborhoodLocator $neighborhoods,
    ) {
    }

    /** Appelée à l'acceptation d'une réservation : crée la course avec ses copies figées. */
    public function createFromReservation(Reservation $reservation, Driver $driver): Trip
    {
        $client = User::find($reservation->client_id);
        $driverUser = $driver->user();
        $pickup = $reservation->pickup;
        $destination = $reservation->destination;

        [$pLng, $pLat] = $pickup['location']['coordinates'];
        [$dLng, $dLat] = $destination['location']['coordinates'];

        return Trip::create([
            'reservation_id'                    => $reservation->sid(),
            'client_id'                         => $reservation->client_id,
            'driver_id'                         => $driver->sid(),
            'status'                            => Trip::ACCEPTED,
            'pickup'                            => $pickup,
            'destination'                       => $destination,
            'estimated_price'                   => $reservation->estimated_price,
            'final_price'                       => null,
            'payment_method'                    => $reservation->payment_method,
            'payment_status'                    => 'unpaid',
            'requested_at'                      => $reservation->requested_at,
            'accepted_at'                       => now(),
            'started_at'                        => null,
            'completed_at'                      => null,
            'client_name_snapshot'              => $client?->fullName(),
            'client_phone_snapshot'             => $client?->phone,
            'driver_name_snapshot'              => $driverUser?->fullName(),
            'driver_phone_snapshot'             => $driverUser?->phone,
            'motorcycle_snapshot'               => $driver->motorcycle,
            'pickup_neighborhood_snapshot'      => $this->neighborhoods->snapshot((float) $pLng, (float) $pLat),
            'destination_neighborhood_snapshot' => $this->neighborhoods->snapshot((float) $dLng, (float) $dLat),
            'status_history'                    => [['status' => Trip::ACCEPTED, 'at' => now(), 'by' => $driverUser?->sid()]],
        ]);
    }

    /** EF19 : le conducteur démarre la course. */
    public function start(Driver $driver, string $tripId): Trip
    {
        $trip = $this->ownedByDriver($driver, $tripId);

        $ok = Mongo::transition(Trip::class, $tripId, [['status', '=', Trip::ACCEPTED]],
            ['status' => Trip::IN_PROGRESS, 'started_at' => now()],
            ['status_history' => ['status' => Trip::IN_PROGRESS, 'at' => now(), 'by' => $driver->user_id]]);

        if (! $ok) {
            throw new BusinessRuleException('Cette course ne peut pas être démarrée (statut : ' . $trip->status . ').', 409);
        }

        $this->availability->markBusy($driver->sid());

        return Trip::find($tripId);
    }

    /** EF20 / EF22 : le conducteur termine la course et enregistre le prix final et le paiement. */
    public function complete(Driver $driver, string $tripId, ?int $finalPrice, bool $paid): Trip
    {
        $trip = $this->ownedByDriver($driver, $tripId);

        $ok = Mongo::transition(Trip::class, $tripId, [['status', '=', Trip::IN_PROGRESS]], [
            'status'         => Trip::COMPLETED,
            'completed_at'   => now(),
            'final_price'    => $finalPrice ?? $trip->estimated_price,
            'payment_status' => $paid ? 'paid' : 'unpaid',
        ], ['status_history' => ['status' => Trip::COMPLETED, 'at' => now(), 'by' => $driver->user_id]]);

        if (! $ok) {
            throw new BusinessRuleException('Seule une course en cours peut être terminée.', 409);
        }

        Mongo::transition(Reservation::class, $trip->reservation_id, [], ['is_active' => false]);
        $this->availability->restoreAvailable($driver->sid());

        return Trip::find($tripId);
    }

    /** EF16 : le client annule une course ACCEPTÉE. Interdit une fois démarrée. */
    public function cancelByClient(User $client, string $tripId): Trip
    {
        $trip = Trip::find($tripId);
        if (! $trip || $trip->client_id !== $client->sid()) {
            throw new BusinessRuleException('Course introuvable.', 404);
        }

        if ($trip->status === Trip::IN_PROGRESS) {
            throw new BusinessRuleException('Une course déjà démarrée ne peut plus être annulée.', 409);
        }

        $ok = Mongo::transition(Trip::class, $tripId, [['status', '=', Trip::ACCEPTED]],
            ['status' => Trip::CANCELLED, 'cancelled_at' => now(), 'cancelled_by' => 'client'],
            ['status_history' => ['status' => Trip::CANCELLED, 'at' => now(), 'by' => $client->sid()]]);

        if (! $ok) {
            throw new BusinessRuleException('Cette course ne peut plus être annulée.', 409);
        }

        Mongo::transition(Reservation::class, $trip->reservation_id, [],
            ['status' => Reservation::CANCELLED, 'is_active' => false, 'cancelled_at' => now()]);
        $this->availability->restoreAvailable($trip->driver_id);

        return Trip::find($tripId);
    }

    private function ownedByDriver(Driver $driver, string $tripId): Trip
    {
        $trip = Trip::find($tripId);

        if (! $trip || $trip->driver_id !== $driver->sid()) {
            throw new BusinessRuleException('Course introuvable.', 404);
        }

        return $trip;
    }
}
