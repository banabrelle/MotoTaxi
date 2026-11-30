<?php

namespace App\Models;

use App\Models\Concerns\HasStringId;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Collection "neighborhoods" : référentiel des quartiers (polygone GeoJSON).
 * L'_id est un code lisible (ex : "NBH01"), recopié dans les courses (snapshot).
 */
class Neighborhood extends Model
{
    use HasStringId;

    protected $connection = 'mongodb';
    protected $collection = 'neighborhoods';

    protected $fillable = ['name', 'city', 'polygon'];

    protected function casts(): array
{
    return [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
}
