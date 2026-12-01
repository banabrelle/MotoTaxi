<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/** Crée le compte administrateur (il n'existe pas d'inscription publique pour ce rôle). */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $phone = env('MOTOTAXI_ADMIN_PHONE', '+237600000000');

        if (User::where('phone', $phone)->exists()) {
            $this->command?->warn('Administrateur déjà présent.');

            return;
        }

        User::create([
            'first_name'     => 'Admin',
            'last_name'      => 'MotoTaxi',
            'phone'          => $phone,
            'email'          => env('MOTOTAXI_ADMIN_EMAIL', 'admin@mototaxi.test'),
            'password'       => env('MOTOTAXI_ADMIN_PASSWORD', 'Admin@12345'),
            'role'           => User::ROLE_ADMIN,
            'account_status' => User::STATUS_ACTIVE,
        ]);

        $this->command?->info("Administrateur créé : {$phone} (mot de passe par défaut : Admin@12345 — à changer !)");
    }
}
