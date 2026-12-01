<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Comptes de DÉMONSTRATION (mot de passe : Demo@1234)
 *   client      : +237670000001
 *   conducteurs : +237670000011, +237670000012, +237670000013 (déjà validés)
 * Pour les faire apparaître sur la carte : php artisan mototaxi:simulate-drivers
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->user('Amina', 'Demo', '+237670000001', User::ROLE_CLIENT);

        $motos = [
            ['Yamaha', 'YBR 125', 'AB-111-CD'],
            ['Honda', 'CG 125', 'AB-222-CD'],
            ['TVS', 'Apache', 'AB-333-CD'],
        ];

        foreach ($motos as $i => [$brand, $model, $plate]) {
            $user = $this->user('Conducteur', 'Demo' . ($i + 1), '+23767000001' . ($i + 1), User::ROLE_DRIVER);

            if (! Driver::where('user_id', $user->sid())->exists()) {
                Driver::create([
                    'user_id'             => $user->sid(),
                    'license_number'      => 'PERMIS-DEMO-' . ($i + 1),
                    'motorcycle'          => ['brand' => $brand, 'model' => $model, 'registration' => $plate],
                    'verification_status' => Driver::VERIF_VALIDATED,
                    'rating_average'      => 0,
                    'ratings_count'       => 0,
                ]);
            }
        }

        $this->command?->info('Comptes de démonstration prêts (mot de passe : Demo@1234).');
    }

    private function user(string $first, string $last, string $phone, string $role): User
    {
        return User::where('phone', $phone)->first() ?? User::create([
            'first_name'     => $first,
            'last_name'      => $last,
            'phone'          => $phone,
            'password'       => 'Demo@1234',
            'role'           => $role,
            'account_status' => User::STATUS_ACTIVE,
        ]);
    }
}
