<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

/** Formatage des dates (fuseau Africa/Douala) et des montants pour l'affichage. */
final class Fmt
{
    public static function dt(mixed $date, string $format = 'd/m/Y H:i'): string
    {
        if (! $date) {
            return '—';
        }

        $carbon = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);

        return $carbon->timezone(config('mototaxi.timezone', 'Africa/Douala'))->format($format);
    }

    public static function money(mixed $amount): string
    {
        if ($amount === null) {
            return '—';
        }

        return number_format((float) $amount, 0, ',', ' ') . ' ' . config('mototaxi.currency', 'FCFA');
    }
}
