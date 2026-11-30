<?php

namespace App\Models;

use App\Models\Concerns\HasStringId;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Collection "trips" : la course, créée dès que le conducteur ACCEPTE la réservation.
 *
 * Cycle : accepted -> in_progress -> completed
 *         accepted -> cancelled (annulation possible après acceptation, jamais après le démarrage)
 *
 * Copies figées (snapshots) : nom, téléphone, moto, quartiers... recopiés à l'acceptation
 * pour que l'historique reste stable et que Q4 n'ait pas besoin de jointure.
 * status_history : tableau BORNÉ (au plus 4 transitions), donc embarqué sans risque.
 */
class Trip extends Model
{
    use HasStringId;

    protected $connection = 'mongodb';
    protected $collection = 'trips';

    public const ACCEPTED    = 'accepted';
    public const IN_PROGRESS = 'in_progress';
    public const COMPLETED   = 'completed';
    public const CANCELLED   = 'cancelled';

    public const ACTIVE_STATUSES = [self::ACCEPTED, self::IN_PROGRESS];

    protected $fillable = [
        'reservation_id', 'client_id', 'driver_id', 'status',
        'pickup', 'destination', 'estimated_price', 'final_price',
        'payment_method', 'payment_status',
        'requested_at', 'accepted_at', 'started_at', 'completed_at', 'cancelled_at', 'cancelled_by',
        'client_name_snapshot', 'client_phone_snapshot',
        'driver_name_snapshot', 'driver_phone_snapshot', 'motorcycle_snapshot',
        'pickup_neighborhood_snapshot', 'destination_neighborhood_snapshot',
        'status_history',
    ];

    protected function casts(): array
    {
        return [
            'pickup'                            => 'array',
            'destination'                       => 'array',
            'estimated_price'                   => 'integer',
            'final_price'                       => 'integer',
            'requested_at'                      => 'datetime',
            'accepted_at'                       => 'datetime',
            'started_at'                        => 'datetime',
            'completed_at'                      => 'datetime',
            'cancelled_at'                      => 'datetime',
            'motorcycle_snapshot'               => 'array',
            'pickup_neighborhood_snapshot'      => 'array',
            'destination_neighborhood_snapshot' => 'array',
            'status_history'                    => 'array',
            'created_at'                        => 'datetime',
            'updated_at'                        => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE_STATUSES, true);
    }
}
