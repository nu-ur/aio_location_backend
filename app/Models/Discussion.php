<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discussion extends Model
{
    use HasFactory;

    protected $fillable = [
        'reservation_id',
        'email_proprietaire',
        'nom_proprietaire',
        'email_voyageur',
        'nom_voyageur',
        'titre_objet',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }
}
