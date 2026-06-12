<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activite extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'titre',
        'ville',
        'description',
        'prix',
        'duree',
        'lieu',
        'image',
        'categorie',
        'note',
        'difficulte',
        'horaires',
        'statut',
    ];

    protected $casts = [
        'horaires' => 'array',
        'note'     => 'float',
        'prix'     => 'float',
    ];

    public function proprietaire()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    protected function image(): Attribute
    {
        return Attribute::make(
            get: function ($value) {
                // If the field is empty, return a placeholder or null
                if (!$value) return null;

                // This converts 'activites/image.jpg' into 'http://localhost:8000/storage/activites/image.jpg'
                return asset('storage/' . $value);
            }
        );
    }
}
