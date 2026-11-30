<?php

namespace App\Models;

use App\Models\Concerns\HasStringId;
use MongoDB\Laravel\Eloquent\Model;

/**
 * Collection "drivers" : profil professionnel (permis, moto, validation, note moyenne).
 * La moto est un objet-valeur IMBRIQUÉ (motorcycle{}), les autres liens sont des références.
 * La disponibilité (offline/available/...) n'est PAS ici : elle vit dans Redis.
 */
class Driver extends Model
{
    use HasStringId;

    protected $connection = 'mongodb';
    protected $collection = 'drivers';

    public const VERIF_PENDING   = 'pending';
    public const VERIF_VALIDATED = 'validated';
    public const VERIF_REJECTED  = 'rejected';

    protected $fillable = [
        'user_id', 'license_number', 'motorcycle', 'verification_status',
        'rating_average', 'ratings_count',
    ];

    protected function casts(): array
    {
        return [
            'motorcycle'     => 'array',
            'rating_average' => 'float',
            'ratings_count'  => 'integer',
            'created_at'     => 'datetime',
            'updated_at'     => 'datetime',
        ];
    }

    public function isValidated(): bool
    {
        return $this->verification_status === self::VERIF_VALIDATED;
    }

    public function user(): ?User
    {
        return User::find($this->user_id);
    }
}
