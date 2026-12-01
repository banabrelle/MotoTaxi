<?php

return [
    'currency' => 'FCFA',
    'timezone' => 'Africa/Douala',

    'search' => [
        'default_radius_km' => (float) env('MOTOTAXI_RADIUS_DEFAULT', 1),
        'max_radius_km' => (float) env('MOTOTAXI_RADIUS_MAX', 3),
    ],

    'reservation' => [
        'expiry_seconds' => (int) env('MOTOTAXI_RESERVATION_EXPIRY', 120),
        'lock_ttl_ms' => (int) env('MOTOTAXI_LOCK_TTL_MS', 10000),
    ],

    'gps' => [
        'fresh_seconds' => (int) env('MOTOTAXI_GPS_FRESH', 60),
        'last_seen_ttl' => (int) env('MOTOTAXI_GPS_TTL', 120),
        'stale_cleanup_seconds' => (int) env('MOTOTAXI_GPS_CLEANUP', 300),
    ],

    'pricing' => [
        'per_km' => (int) env('MOTOTAXI_PRICE_PER_KM', 150),
        'min_fare' => (int) env('MOTOTAXI_MIN_FARE', 300),
        'round_to' => (int) env('MOTOTAXI_ROUND_TO', 50),
        'road_factor' => (float) env('MOTOTAXI_ROAD_FACTOR', 1.3),
    ],

    'map' => [
        'center' => [7.3167, 13.5833],
        'zoom' => 14,
    ],

    'redis_connection' => env('MOTOTAXI_REDIS_CONNECTION', 'default'),
    'redis_cluster_enabled' => (bool) env('MOTOTAXI_REDIS_CLUSTER_ENABLED', false),
];
