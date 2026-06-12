<?php

namespace App\Http\Controllers;

use App\Models\Avis;
use App\Models\Reservation;
use Illuminate\Http\Request;

class AvisController extends Controller
{
    public function index(Request $request)
    {
        $query = Avis::with('reservation:id,type,item_id,item_titre');

        if ($request->filled('reservation_id')) {
            $query->where('reservation_id', $request->reservation_id);
        }

        return response()->json($query->latest()->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reservation_id' => 'required|exists:reservations,id',
            'note'           => 'required|numeric|min:1|max:5',
            'commentaire'    => 'required|string',
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);

        if ($reservation->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        if ($reservation->statut !== 'terminee') {
            return response()->json(['message' => 'Vous ne pouvez noter qu\'une réservation terminée.'], 422);
        }

        if ($reservation->avis()->exists()) {
            return response()->json(['message' => 'Vous avez déjà soumis un avis pour cette réservation.'], 422);
        }

        $avis = Avis::create([
            'reservation_id' => $data['reservation_id'],
            'note'           => $data['note'],
            'commentaire'    => $data['commentaire'],
            'auteur'         => $request->user()->name,
        ]);

        return response()->json($avis, 201);
    }
}
