<?php

namespace App\Models;

use App\Models\Concerns\HasStringId;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Collection "reservations" : la DEMANDE d'un client à un conducteur.
 *
 * Cycle : pending -> accepted | rejected | cancelled | expired
 *
 * Champs ajoutés au modèle du document d'agrégats (nécessaires car la course n'est
 * créée qu'à l'acceptation) : pickup, destination, estimated_price, payment_method, is_active.
 *
 * is_active = true tant que la demande (puis la course) est "en vie". Deux index uniques
 * PARTIELS (driver_id et client_id, quand is_active = true) garantissent côté MongoDB
 * qu'un conducteur n'a qu'une réservation active et qu'un client n'en a qu'une aussi.
 */
class Reservation extends Model
{
    use HasStringId;

    protected $connection = 'mongodb';
    protected $collection = 'reservations';

    public const PENDING   = 'pending';
    public const ACCEPTED  = 'accepted';
    public const REJECTED  = 'rejected';
    public const CANCELLED = 'cancelled';
    public const EXPIRED   = 'expired';

    protected $fillable = [
        'client_id', 'driver_id', 'status', 'is_active', 'requested_at', 'expires_at',
        'idempotency_key', 'trip_id', 'pickup', 'destination', 'estimated_price', 'payment_method',
    ];

    protected function casts(): array
    {
        return [
            'is_active'       => 'boolean',
            'requested_at'    => 'datetime',
            'expires_at'      => 'datetime',
            'pickup'          => 'array',
            'destination'     => 'array',
            'estimated_price' => 'integer',
            'created_at'      => 'datetime',
            'updated_at'      => 'datetime',
        ];
    }
}
