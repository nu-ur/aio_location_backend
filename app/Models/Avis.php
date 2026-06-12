<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Avis extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'note',
        'commentaire',
        'auteur',
    ];

    protected $casts = [
        'note' => 'float',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
}
