<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Tâches planifiées de MotoTaxi (lancées par "php artisan schedule:work") :
|  - expiration des demandes restées sans réponse (EF36)
|  - nettoyage des conducteurs dont la position est périmée dans Redis
|  - réconciliation des statuts Redis avec les courses MongoDB
*/
Schedule::command('mototaxi:expire-reservations')->everyMinute()->withoutOverlapping();
Schedule::command('mototaxi:clean-stale-drivers')->everyMinute()->withoutOverlapping();
Schedule::command('mototaxi:reconcile')->everyFiveMinutes()->withoutOverlapping();
