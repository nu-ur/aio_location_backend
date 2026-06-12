<?php

namespace App\Http\Controllers;

use App\Models\Activite;
use App\Models\Hebergement;
use App\Models\Reservation;
use App\Models\Vehicule;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Reservation::where(function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->orWhere('email_proprietaire', $user->email);
        });

        if ($request->filled('statut')) {
            $query->where('statut', $request->statut);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        $reservations = $query->with('discussion:id,reservation_id')->latest()->get();

        // Batch-load listing images (2 queries regardless of reservation count)
        $hIds = $reservations->where('type', 'hebergement')->pluck('item_id')->unique()->values();
        $vIds = $reservations->where('type', 'vehicule')->pluck('item_id')->unique()->values();

        $hImages = Hebergement::whereIn('id', $hIds)->pluck('image', 'id');
        $vImages  = Vehicule::whereIn('id', $vIds)->pluck('image', 'id');

        $toUrl = fn(?string $p) => $p
            ? (str_starts_with($p, 'http') ? $p : asset('storage/' . $p))
            : null;

        return response()->json($reservations->map(function ($r) use ($hImages, $vImages, $toUrl) {
            $data = $r->toArray();
            $data['item_image']    = match ($r->type) {
                'hebergement' => $toUrl($hImages[$r->item_id] ?? null),
                'vehicule'    => $toUrl($vImages[$r->item_id]  ?? null),
                default       => null,
            };
            $data['discussion_id'] = $r->discussion?->id;
            return $data;
        }));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'       => 'required|in:hebergement,vehicule,activite',
            'item_id'    => 'required|integer',
            'date_debut' => 'required|date|after_or_equal:today',
            'date_fin'   => 'required|date|after:date_debut',
        ]);

        $item = $this->resolveItem($data['type'], $data['item_id']);

        if (!$item) {
            return response()->json(['message' => 'Annonce introuvable.'], 404);
        }

        // Empêche le propriétaire de réserver sa propre annonce
        if (isset($item->user_id) && $item->user_id === $request->user()->id) {
            return response()->json([
                'message' => 'Vous ne pouvez pas réserver votre propre annonce.',
            ], 403);
        }

        // Vérifie qu'aucune réservation confirmée ne chevauche ces dates
        if (in_array($data['type'], ['hebergement', 'vehicule'])) {
            $conflit = Reservation::where('type', $data['type'])
                ->where('item_id', $data['item_id'])
                ->where('statut', 'confirmee')
                ->where('date_debut', '<', $data['date_fin'])
                ->where('date_fin',   '>', $data['date_debut'])
                ->exists();

            if ($conflit) {
                return response()->json([
                    'message' => 'Ces dates ne sont pas disponibles. Une réservation confirmée existe déjà sur cette période.',
                ], 409);
            }
        }

        $priceField = $data['type'] === 'vehicule' ? 'prix_par_jour' : ($data['type'] === 'hebergement' ? 'prix_par_nuit' : 'prix');
        $days = (int) now()->parse($data['date_debut'])->diffInDays($data['date_fin']);
        $total = $days * $item->$priceField;

        $proprietaire = $item->proprietaire;

        $reservation = Reservation::create([
            'user_id'            => $request->user()->id,
            'type'               => $data['type'],
            'item_id'            => $data['item_id'],
            'item_titre'         => $item->titre,
            'item_adresse'       => $item->adresse ?? ($item->ville ?? ''),
            'date_debut'         => $data['date_debut'],
            'date_fin'           => $data['date_fin'],
            'prix_unitaire'      => $item->$priceField,
            'montant_total'      => $total,
            'nom_voyageur'       => $request->user()->name,
            'email_voyageur'     => $request->user()->email,
            'email_proprietaire' => $proprietaire->email,
        ]);

        return response()->json($reservation, 201);
    }

    public function show(Request $request, Reservation $reservation)
    {
        $user = $request->user();

        if ($reservation->user_id !== $user->id && $reservation->email_proprietaire !== $user->email) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        return response()->json($reservation->load(['avis', 'discussion']));
    }

    public function updateStatut(Request $request, Reservation $reservation)
    {
        $data = $request->validate([
            'statut' => 'required|in:confirmee,annulee,terminee',
        ]);

        $user = $request->user();

        if ($reservation->email_proprietaire !== $user->email && $reservation->user_id !== $user->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $reservation->update(['statut' => $data['statut']]);

        return response()->json($reservation);
    }

    // ─── PATCH /api/reservations/{id}/payer ──────────────────────────────────
    // Traveller confirms payment after the owner has accepted the reservation
    public function marquerPaye(Request $request, Reservation $reservation)
    {
        $user = $request->user();

        if ($reservation->user_id !== $user->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        if ($reservation->statut !== 'confirmee') {
            return response()->json(['message' => 'La réservation doit être confirmée avant de procéder au paiement.'], 422);
        }

        if ($reservation->statut_paiement === 'paye') {
            return response()->json(['message' => 'Cette réservation est déjà payée.'], 422);
        }

        $reservation->update(['statut_paiement' => 'paye']);

        return response()->json($reservation);
    }

    // ─── PATCH /api/reservations/{id}/annuler ─────────────────────────────────
    // Allows a traveller to cancel their own reservation
    public function annulerParVoyageur(Request $request, Reservation $reservation)
    {
        $user = $request->user();

        if ($reservation->user_id !== $user->id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        if (!in_array($reservation->statut, ['en_attente', 'confirmee'])) {
            return response()->json(['message' => 'Cette réservation ne peut plus être annulée.'], 422);
        }

        $reservation->update(['statut' => 'annulee']);

        return response()->json($reservation);
    }

    private function resolveItem(string $type, int $id): ?object
    {
        return match ($type) {
            'hebergement' => Hebergement::find($id),
            'vehicule'    => Vehicule::find($id),
            'activite'    => Activite::find($id),
            default       => null,
        };
    }
}
