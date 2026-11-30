<?php

namespace App\Console\Commands;

use App\Services\DriverAvailabilityService;
use App\Support\Redis\RedisStore;
use Illuminate\Console\Command;

class CleanStaleDrivers extends Command
{
    protected $signature = 'mototaxi:clean-stale-drivers';

    protected $description = 'Retire de l\'index GEO Redis les conducteurs dont la position est périmée';

    public function handle(RedisStore $redis): int
    {
        $ids = $redis->geoMembers();
        $lastSeens = $redis->getLastSeens($ids);
        $statuses = $redis->getStatuses($ids);
        $limit = (int) config('mototaxi.gps.stale_cleanup_seconds');
        $removed = 0;

        foreach ($ids as $id) {
            $status = $statuses[$id] ?? null;

            // Un conducteur réservé ou en course n'est jamais nettoyé automatiquement.
            if (in_array($status, [DriverAvailabilityService::RESERVED, DriverAvailabilityService::BUSY], true)) {
                continue;
            }

            $seen = $lastSeens[$id] ?? null;
            if ($seen === null || (time() - (int) $seen) > $limit) {
                $redis->geoRemove($id);
                $redis->setStatus($id, DriverAvailabilityService::OFFLINE);
                $removed++;
            }
        }

        $this->info("{$removed} conducteur(s) retiré(s) de l'index GEO.");

        return self::SUCCESS;
    }
}
