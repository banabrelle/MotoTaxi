<?php

/*
|--------------------------------------------------------------------------
| Paramètres métier de MotoTaxi
|--------------------------------------------------------------------------
| Toutes les valeurs "à décider" (délais, rayon, tarif...) sont ici, au même
| endroit. Chacune peut être changée dans le fichier .env sans toucher au code.
*/

return [

    'currency' => 'FCFA',

    // Fuseau utilisé pour les statistiques journalières (règle métier : Africa/Douala).
    'timezone' => 'Africa/Douala',

    // Recherche de conducteurs (Q1)
    'search' => [
        'default_radius_km' => (float) env('MOTOTAXI_RADIUS_DEFAULT', 1),
        'max_radius_km'     => (float) env('MOTOTAXI_RADIUS_MAX', 3),
    ],

    // Réservation
    'reservation' => [
        // Une demande sans réponse expire après ce délai (EF36).
        'expiry_seconds' => (int) env('MOTOTAXI_RESERVATION_EXPIRY', 120),
        // Durée du verrou Redis : protège seulement la phase de création de la demande.
        'lock_ttl_ms'    => (int) env('MOTOTAXI_LOCK_TTL_MS', 10000),
    ],

    // GPS / fraîcheur des positions
    'gps' => [
        // Un conducteur n'est "récent" que si sa dernière position a moins de N secondes.
        'fresh_seconds'        => (int) env('MOTOTAXI_GPS_FRESH', 60),
        // Durée de vie de la clé driver:{id}:last_seen dans Redis.
        'last_seen_ttl'        => (int) env('MOTOTAXI_GPS_TTL', 120),
        // Au-delà, le nettoyage retire le conducteur de l'index GEO.
        'stale_cleanup_seconds' => (int) env('MOTOTAXI_GPS_CLEANUP', 300),
    ],

    // Tarification simple (estimation) : distance à vol d'oiseau x coefficient routier x prix/km
    'pricing' => [
        'per_km'      => (int) env('MOTOTAXI_PRICE_PER_KM', 150),
        'min_fare'    => (int) env('MOTOTAXI_MIN_FARE', 300),
        'round_to'    => (int) env('MOTOTAXI_ROUND_TO', 50),
        'road_factor' => (float) env('MOTOTAXI_ROAD_FACTOR', 1.3),
    ],

    // Carte (Ngaoundéré)
    'map' => [
        'center' => [7.3167, 13.5833], // [latitude, longitude]
        'zoom'   => 14,
    ],

    // Nom de la connexion Redis (config/database.php -> redis)
    'redis_connection' => env('MOTOTAXI_REDIS_CONNECTION', 'default'),
];
