<?php

namespace App\Console\Commands;

use App\Services\ReservationService;
use Illuminate\Console\Command;

class ExpireReservations extends Command
{
    protected $signature = 'mototaxi:expire-reservations';

    protected $description = 'Expire les demandes de course restées sans réponse et libère les conducteurs (EF36)';

    public function handle(ReservationService $reservations): int
    {
        $count = $reservations->expireDue();
        $this->info("{$count} demande(s) expirée(s).");

        return self::SUCCESS;
    }
}
