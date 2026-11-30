<?php

namespace App\Providers;

use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        Carbon::setLocale('fr');

        // Directives Blade : @dt($date) affiche la date à l'heure de Douala, @money($montant) un prix en FCFA.
        Blade::directive('dt', fn ($expression) => "<?php echo e(" . Fmt::class . "::dt({$expression})); ?>");
        Blade::directive('money', fn ($expression) => "<?php echo e(" . Fmt::class . "::money({$expression})); ?>");
    }
}
