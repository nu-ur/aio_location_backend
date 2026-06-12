<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'item_id',
        'item_titre',
        'item_adresse',
        'date_debut',
        'date_fin',
        'prix_unitaire',
        'montant_total',
        'statut',
        'statut_paiement',
        'nom_voyageur',
        'email_voyageur',
        'email_proprietaire',
    ];

    protected $casts = [
        'date_debut'    => 'date:Y-m-d',
        'date_fin'      => 'date:Y-m-d',
        'montant_total' => 'float',
        'prix_unitaire' => 'float',
    ];

    public function voyageur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function avis()
    {
        return $this->hasOne(Avis::class);
    }

    public function discussion()
    {
        return $this->hasOne(Discussion::class);
    }
}
