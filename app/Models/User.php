<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'statut',
        'type_proprietaire',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
        ];
    }

    public function hebergements()
    {
        return $this->hasMany(Hebergement::class);
    }

    public function vehicules()
    {
        return $this->hasMany(Vehicule::class);
    }

    public function activites()
    {
        return $this->hasMany(Activite::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }
}
