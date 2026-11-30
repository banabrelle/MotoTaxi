<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use MongoDB\Database;

/**
 * Création / suppression des 6 collections MongoDB, de leurs validateurs ($jsonSchema)
 * et de leurs index.
 *
 * Utilisé par la migration Laravel ET par la commande "php artisan mototaxi:install-database"
 * (solution de secours si la table des migrations pose problème sur MongoDB).
 * Toutes les opérations sont idempotentes : on peut les relancer sans danger.
 */
final class MongoSchema
{
    public const COLLECTIONS = ['users', 'drivers', 'reservations', 'trips', 'ratings', 'neighborhoods'];

    public static function database(): Database
    {
        $connection = DB::connection('mongodb');

        return method_exists($connection, 'getDatabase') ? $connection->getDatabase() : $connection->getMongoDB();
    }

    public static function install(): void
    {
        $db = self::database();
        $existing = [];
        foreach ($db->listCollectionNames() as $name) {
            $existing[$name] = true;
        }

        foreach (self::validators() as $name => $schema) {
            if (! isset($existing[$name])) {
                $db->createCollection($name, [
                    'validator'        => ['$jsonSchema' => $schema],
                    'validationLevel'  => 'moderate',
                    'validationAction' => 'error',
                ]);
            }
        }

        foreach (self::indexes() as $name => $indexes) {
            $db->selectCollection($name)->createIndexes($indexes);
        }
    }

    public static function uninstall(): void
    {
        $db = self::database();
        foreach (self::COLLECTIONS as $name) {
            $db->dropCollection($name);
        }
    }

    /** Validateurs : champs obligatoires et valeurs autorisées (statuts, rôles...). */
    private static function validators(): array
    {
        $num = ['bsonType' => ['int', 'long', 'double', 'decimal']];

        return [
            'users' => [
                'bsonType' => 'object',
                'required' => ['first_name', 'last_name', 'phone', 'password', 'role', 'account_status'],
                'properties' => [
                    'phone'          => ['bsonType' => 'string'],
                    'role'           => ['enum' => ['client', 'conducteur', 'administrateur']],
                    'account_status' => ['enum' => ['active', 'suspended']],
                ],
            ],
            'drivers' => [
                'bsonType' => 'object',
                'required' => ['user_id', 'license_number', 'motorcycle', 'verification_status'],
                'properties' => [
                    'verification_status' => ['enum' => ['pending', 'validated', 'rejected']],
                    'rating_average'      => $num,
                ],
            ],
            'reservations' => [
                'bsonType' => 'object',
                'required' => ['client_id', 'driver_id', 'status', 'is_active', 'requested_at', 'expires_at', 'idempotency_key'],
                'properties' => [
                    'status'    => ['enum' => ['pending', 'accepted', 'rejected', 'cancelled', 'expired']],
                    'is_active' => ['bsonType' => 'bool'],
                ],
            ],
            'trips' => [
                'bsonType' => 'object',
                'required' => ['reservation_id', 'client_id', 'driver_id', 'status', 'estimated_price'],
                'properties' => [
                    'status'          => ['enum' => ['accepted', 'in_progress', 'completed', 'cancelled']],
                    'estimated_price' => $num,
                    'payment_status'  => ['enum' => ['unpaid', 'paid']],
                ],
            ],
            'ratings' => [
                'bsonType' => 'object',
                'required' => ['trip_id', 'client_id', 'driver_id', 'score'],
                'properties' => [
                    'score' => ['bsonType' => ['int', 'long'], 'minimum' => 1, 'maximum' => 5],
                ],
            ],
            'neighborhoods' => [
                'bsonType' => 'object',
                'required' => ['name', 'city', 'polygon'],
            ],
        ];
    }

    /** Index : simples, composés, uniques, partiels et géospatiaux (2dsphere). */
    private static function indexes(): array
    {
        $active = ['partialFilterExpression' => ['is_active' => true]];

        return [
            'users' => [
                ['key' => ['phone' => 1], 'name' => 'users_phone_unique', 'unique' => true],
                // email facultatif : unique seulement quand il existe
                ['key' => ['email' => 1], 'name' => 'users_email_unique', 'unique' => true,
                    'partialFilterExpression' => ['email' => ['$type' => 'string']]],
                ['key' => ['role' => 1, 'account_status' => 1], 'name' => 'users_role_status'],
            ],
            'drivers' => [
                ['key' => ['user_id' => 1], 'name' => 'drivers_user_unique', 'unique' => true],
                ['key' => ['verification_status' => 1], 'name' => 'drivers_verification'],
            ],
            'reservations' => [
                ['key' => ['client_id' => 1, 'status' => 1, 'requested_at' => -1], 'name' => 'res_client_status_date'],
                ['key' => ['driver_id' => 1, 'status' => 1, 'requested_at' => -1], 'name' => 'res_driver_status_date'],
                ['key' => ['status' => 1, 'expires_at' => 1], 'name' => 'res_status_expires'],
                // Exclusivité garantie par MongoDB : une seule réservation active par conducteur / par client
                ['key' => ['driver_id' => 1], 'name' => 'res_one_active_per_driver', 'unique' => true] + $active,
                ['key' => ['client_id' => 1], 'name' => 'res_one_active_per_client', 'unique' => true] + $active,
                // Idempotence : la même requête rejouée ne crée pas de doublon
                ['key' => ['client_id' => 1, 'idempotency_key' => 1], 'name' => 'res_idempotency_unique', 'unique' => true],
            ],
            'trips' => [
                ['key' => ['reservation_id' => 1], 'name' => 'trips_reservation_unique', 'unique' => true],
                ['key' => ['client_id' => 1, 'status' => 1, 'requested_at' => -1], 'name' => 'trips_client_status_date'],   // Q2
                ['key' => ['driver_id' => 1, 'completed_at' => -1], 'name' => 'trips_driver_completed'],                    // Q3
                ['key' => ['driver_id' => 1, 'status' => 1, 'completed_at' => 1], 'name' => 'trips_driver_status_completed'], // Q5
                ['key' => ['pickup_neighborhood_snapshot.code' => 1, 'completed_at' => 1], 'name' => 'trips_pickup_hood'],  // Q4 départ
                ['key' => ['destination_neighborhood_snapshot.code' => 1, 'completed_at' => 1], 'name' => 'trips_dest_hood'], // Q4 arrivée
                ['key' => ['requested_at' => -1], 'name' => 'trips_requested'],                                             // administration
            ],
            'ratings' => [
                ['key' => ['trip_id' => 1, 'client_id' => 1], 'name' => 'ratings_trip_client_unique', 'unique' => true],
                ['key' => ['driver_id' => 1, 'created_at' => -1], 'name' => 'ratings_driver_date'],
            ],
            'neighborhoods' => [
                ['key' => ['polygon' => '2dsphere'], 'name' => 'hood_polygon_2dsphere'],
                ['key' => ['name' => 1, 'city' => 1], 'name' => 'hood_name_city_unique', 'unique' => true],
            ],
        ];
    }
}
