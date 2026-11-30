<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use App\Models\Trip;
use App\Services\DriverAvailabilityService;
use App\Support\Redis\RedisStore;
use Illuminate\Console\Command;

/**
 * Réconciliation MongoDB -> Redis (il n'existe pas de transaction entre les deux bases).
 * MongoDB fait foi : si une réservation / course est active, le conducteur doit être
 * "reserved" ou "busy" dans Redis ; sinon il ne doit pas rester bloqué dans ces états.
 */
class ReconcileDrivers extends Command
{
    protected $signature = 'mototaxi:reconcile';

    protected $description = 'Corrige les statuts des conducteurs dans Redis à partir des réservations et courses MongoDB';

    public function handle(RedisStore $redis): int
    {
        $expected = [];   // driver_id => statut attendu

        foreach (Reservation::where('is_active', true)->get() as $reservation) {
            $status = DriverAvailabilityService::RESERVED;

            if ($reservation->status === Reservation::ACCEPTED && $reservation->trip_id) {
                $trip = Trip::find($reservation->trip_id);
                if ($trip && $trip->status === Trip::IN_PROGRESS) {
                    $status = DriverAvailabilityService::BUSY;
                }
            }
            $expected[$reservation->driver_id] = $status;
        }

        $fixed = 0;

        foreach ($expected as $driverId => $status) {
            $current = $redis->getStatuses([$driverId])[$driverId] ?? null;
            if ($current !== $status) {
                // "reserved" d'une demande encore en attente garde un TTL de sécurité
                $redis->setStatus($driverId, $status);
                $fixed++;
            }
        }

        // Conducteurs bloqués en reserved/busy alors qu'aucune réservation active ne le justifie
        $ids = $redis->geoMembers();
        $statuses = $redis->getStatuses($ids);
        foreach ($ids as $id) {
            $current = $statuses[$id] ?? null;
            if (in_array($current, [DriverAvailabilityService::RESERVED, DriverAvailabilityService::BUSY], true) && ! isset($expected[$id])) {
                $redis->setStatus($id, DriverAvailabilityService::AVAILABLE);
                $fixed++;
            }
        }

        $this->info("{$fixed} statut(s) corrigé(s).");

        return self::SUCCESS;
    }
}
