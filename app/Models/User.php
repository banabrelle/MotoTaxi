<?php

namespace App\Models;

use App\Models\Concerns\HasStringId;
use MongoDB\Laravel\Auth\User as Authenticatable;

/**
 * Collection "users" : compte commun aux trois rôles (client, conducteur, administrateur).
 * Ce modèle REMPLACE le User.php fourni par défaut avec Laravel.
 */
class User extends Authenticatable
{
    use HasStringId;

    protected $connection = 'mongodb';
    protected $collection = 'users';

    public const ROLE_CLIENT = 'client';
    public const ROLE_DRIVER = 'conducteur';
    public const ROLE_ADMIN  = 'administrateur';
    public const ROLES = [self::ROLE_CLIENT, self::ROLE_DRIVER, self::ROLE_ADMIN];

    public const STATUS_ACTIVE    = 'active';
    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'first_name', 'last_name', 'phone', 'email', 'password', 'role', 'account_status',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password'   => 'hashed',   // Laravel hache automatiquement le mot de passe
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function fullName(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    public function isClient(): bool
    {
        return $this->role === self::ROLE_CLIENT;
    }

    public function isDriver(): bool
    {
        return $this->role === self::ROLE_DRIVER;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isActive(): bool
    {
        return $this->account_status === self::STATUS_ACTIVE;
    }

    /** Page d'accueil de l'utilisateur selon son rôle. */
    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_DRIVER => route('driver.dashboard'),
            self::ROLE_ADMIN  => route('admin.dashboard'),
            default           => route('client.dashboard'),
        };
    }

    /** Profil conducteur (collection drivers) si l'utilisateur est conducteur. */
    public function driverProfile(): ?Driver
    {
        return $this->isDriver() ? Driver::where('user_id', $this->sid())->first() : null;
    }
}
