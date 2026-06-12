<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\Reservation;
use Illuminate\Http\Request;

class DiscussionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $discussions = Discussion::where('email_voyageur', $user->email)
            ->orWhere('email_proprietaire', $user->email)
            ->with(['messages' => fn($q) => $q->latest()->limit(1)])
            ->latest()
            ->get();

        return response()->json($discussions);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'reservation_id' => 'required|exists:reservations,id',
            'titre_objet'    => 'required|string|max:255',
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);
        $user = $request->user();

        // Only the owner (email_proprietaire) can initiate a discussion
        if ($reservation->email_proprietaire !== $user->email) {
            return response()->json(['message' => 'Seul le propriétaire peut initier une discussion.'], 403);
        }

        if ($reservation->discussion()->exists()) {
            return response()->json($reservation->discussion, 200);
        }

        $discussion = Discussion::create([
            'reservation_id'     => $data['reservation_id'],
            'titre_objet'        => $data['titre_objet'],
            'email_voyageur'     => $reservation->email_voyageur,
            'nom_voyageur'       => $reservation->nom_voyageur,
            'email_proprietaire' => $reservation->email_proprietaire,
            'nom_proprietaire'   => $reservation->proprietaire_nom ?? '',
        ]);

        return response()->json($discussion, 201);
    }

    public function show(Request $request, Discussion $discussion)
    {
        $user = $request->user();

        if ($discussion->email_voyageur !== $user->email && $discussion->email_proprietaire !== $user->email) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        return response()->json($discussion->load('messages'));
    }
}
