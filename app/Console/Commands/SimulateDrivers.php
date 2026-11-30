<?php

namespace App\Console\Commands;

use App\Models\Driver;
use App\Models\User;
use App\Services\DriverAvailabilityService;
use Illuminate\Console\Command;

/**
 * OUTIL DE DÉMONSTRATION : fait "vivre" les conducteurs de démonstration (créés par
 * DemoSeeder) en leur faisant envoyer une position toutes les 5 secondes, comme le ferait
 * leur téléphone. Pratique pour tester la recherche Q1 quand on est seul devant son ordinateur.
 * Arrêt : Ctrl + C.
 */
class SimulateDrivers extends Command
{
    protected $signature = 'mototaxi:simulate-drivers {--seconds=900 : durée de la simulation}';

    protected $description = 'Simule l\'envoi de positions GPS des conducteurs de démonstration';

    public function handle(DriverAvailabilityService $availability): int
    {
        $drivers = [];
        foreach (User::where('phone', 'regex', '/^\+23767000001/')->where('role', User::ROLE_DRIVER)->get() as $user) {
            $driver = Driver::where('user_id', $user->sid())->first();
            if ($driver && $driver->isValidated()) {
                $drivers[] = $driver;
            }
        }

        if ($drivers === []) {
            $this->error('Aucun conducteur de démonstration. Lancez d\'abord : php artisan db:seed --class=DemoSeeder');

            return self::FAILURE;
        }

        [$lat0, $lng0] = config('mototaxi.map.center');
        $end = time() + (int) $this->option('seconds');
        $this->info(count($drivers) . ' conducteur(s) simulé(s). Ctrl + C pour arrêter.');

        foreach ($drivers as $i => $driver) {
            if ($availability->status($driver->sid()) === DriverAvailabilityService::OFFLINE) {
                $availability->goAvailable($driver);
            }
        }

        while (time() < $end) {
            foreach ($drivers as $i => $driver) {
                // Positions autour du centre, avec un petit déplacement aléatoire
                $lat = $lat0 + 0.003 * ($i - 1) + mt_rand(-20, 20) / 100000;
                $lng = $lng0 + 0.004 * ($i - 1) + mt_rand(-20, 20) / 100000;

                try {
                    $availability->updateLocation($driver, $lng, $lat);
                } catch (\Throwable $e) {
                    $this->warn($driver->sid() . ' : ' . $e->getMessage());
                }
            }
            sleep(5);
        }

        return self::SUCCESS;
    }
}
