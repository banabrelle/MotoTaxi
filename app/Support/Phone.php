<?php

namespace App\Support;

/**
 * Normalise les numéros camerounais : "6 70 00 00 01", "237670000001" ou "+237670000001"
 * deviennent tous "+237670000001". Retourne null si le format est invalide.
 */
final class Phone
{
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/[\s.\-()]/', '', $value);

        if (preg_match('/^(?:\+?237)?([62]\d{8})$/', $digits, $m)) {
            return '+237' . $m[1];
        }

        return null;
    }
}
