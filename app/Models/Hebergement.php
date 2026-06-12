<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Hebergement extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'titre',
        'adresse',
        'prix_par_nuit',
        'note',
        'nb_avis',
        'image',
        'en_vedette',
        'type',
        'lits',
        'salles_de_bain',
        'nb_voyageurs',
        'description',
        'equipements',
        'statut',
    ];

    protected $casts = [
        'equipements' => 'array',
        'en_vedette'  => 'boolean',
        'note'        => 'float',
        'prix_par_nuit' => 'float',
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
