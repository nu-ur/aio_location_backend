<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vehicule extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'titre',
        'adresse',
        'prix_par_jour',
        'note',
        'nb_avis',
        'image',
        'en_vedette',
        'type',
        'carburant',
        'transmission',
        'sieges',
        'description',
        'options',
        'statut',
    ];

    protected $casts = [
        'options'      => 'array',
        'en_vedette'   => 'boolean',
        'note'         => 'float',
        'prix_par_jour' => 'float',
    ];

    public function proprietaire()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? asset('storage/' . $value) : null
        );
    }

    public function images()
    {
        return $this->morphMany(Image::class, 'imageable')->orderBy('ordre');
    }
}
