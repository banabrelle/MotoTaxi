<?php

namespace App\Models;

use App\Models\Concerns\HasStringId;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Collection "ratings" : une note (1 à 5) d'un client pour une course terminée.
 * Un index unique (trip_id, client_id) garantit UNE SEULE note par client et par course.
 */
class Rating extends Model
{
    use HasStringId;

    protected $connection = 'mongodb';
    protected $collection = 'ratings';

    protected $fillable = ['trip_id', 'client_id', 'driver_id', 'score', 'comment'];

    protected function casts(): array
    {
        return [
            'score'      => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
