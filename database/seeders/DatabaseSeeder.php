<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Génère les données de démonstration et de test de charge.
     * Commande : php artisan db:seed
     */
    public function run(): void
    {
        $this->call([
            AdminSeeder::class,
            NeighborhoodSeeder::class,
            LoadTestSeeder::class,
        ]);
    }
}
