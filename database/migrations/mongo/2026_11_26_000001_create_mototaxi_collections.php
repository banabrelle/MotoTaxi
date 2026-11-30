<?php

use App\Support\MongoSchema;
use Illuminate\Database\Migrations\Migration;

/**
 * Crée les 6 collections MongoDB (users, drivers, reservations, trips, ratings,
 * neighborhoods) avec leurs validateurs et leurs index.
 * Le détail est dans App\Support\MongoSchema (pour lire tous les index au même endroit).
 *
 * Commande : php artisan migrate --path=database/migrations/mongo --database=mongodb
 */
return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        MongoSchema::install();
    }

    public function down(): void
    {
        MongoSchema::uninstall();
    }
};
