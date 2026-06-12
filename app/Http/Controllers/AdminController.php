<?php

namespace App\Http\Controllers;

use App\Models\Activite;
use App\Models\Hebergement;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    // ─── GET /api/admin/stats ─────────────────────────────────────────────────
    // Retourne les chiffres clés de la plateforme pour le dashboard admin
    public function stats()
    {
        $result = DB::selectOne("
            SELECT
                (SELECT COUNT(*) FROM users)        AS total_users,
                (SELECT COUNT(*) FROM hebergements) AS total_hebergements,
                (SELECT COUNT(*) FROM vehicules)    AS total_vehicules,
                (SELECT COUNT(*) FROM reservations) AS total_reservations,
                COALESCE(
                    (SELECT SUM(montant_total) FROM reservations
                     WHERE statut IN ('confirmee','terminee')),
                0) AS chiffre_affaires
        ");

        return response()->json($result);
    }

    // ─── GET /api/admin/users ─────────────────────────────────────────────────
    // Retourne la liste complète de tous les utilisateurs
    public function users()
    {
        $users = User::select('id', 'name', 'email', 'role', 'statut', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($users);
    }

    // ─── PATCH /api/admin/users/{user}/role ───────────────────────────────────
    // Modifie le rôle d'un utilisateur (traveller, owner, admin)
    public function updateRole(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => 'required|in:traveller,owner,admin',
        ]);

        $user->update(['role' => $data['role']]);

        return response()->json($user);
    }

    // ─── PATCH /api/admin/users/{user}/statut ─────────────────────────────────
    // Bascule le statut d'un utilisateur entre 'active' et 'suspended'
    public function toggleStatut(User $user)
    {
        $nouveauStatut = $user->statut === 'active' ? 'suspended' : 'active';
        $user->update(['statut' => $nouveauStatut]);

        return response()->json($user);
    }

    // ─── GET /api/admin/listings ──────────────────────────────────────────────
    // Retourne toutes les annonces (hébergements + véhicules) pour la modération
    public function listings()
    {
        // Récupère les hébergements avec le nom du propriétaire
        $hebergements = Hebergement::with('proprietaire:id,name')
            ->get()
            ->map(function ($h) {
                return [
                    'id'           => $h->id,
                    'type'         => 'hebergement',
                    'titre'        => $h->titre,
                    'adresse'      => $h->adresse,
                    'prix'         => $h->prix_par_nuit,
                    'statut'       => $h->statut,
                    'proprietaire' => $h->proprietaire?->name ?? 'Inconnu',
                    'created_at'   => $h->created_at,
                ];
            });

        // Récupère les véhicules avec le nom du propriétaire
        $vehicules = Vehicule::with('proprietaire:id,name')
            ->get()
            ->map(function ($v) {
                return [
                    'id'           => $v->id,
                    'type'         => 'vehicule',
                    'titre'        => $v->titre,
                    'adresse'      => $v->adresse,
                    'prix'         => $v->prix_par_jour,
                    'statut'       => $v->statut,
                    'proprietaire' => $v->proprietaire?->name ?? 'Inconnu',
                    'created_at'   => $v->created_at,
                ];
            });

        // Combine les deux listes et trie par date de création (plus récent en premier)
        $toutesLesAnnonces = $hebergements->concat($vehicules)
            ->sortByDesc('created_at')
            ->values();

        return response()->json($toutesLesAnnonces);
    }

    // ─── PATCH /api/admin/hebergements/{hebergement}/statut ──────────────────
    // Approuve ou rejette un hébergement
    public function moderateHebergement(Request $request, Hebergement $hebergement)
    {
        $data = $request->validate([
            'statut' => 'required|in:approved,rejected,pending',
        ]);

        $hebergement->update(['statut' => $data['statut']]);

        return response()->json(['message' => 'Statut mis à jour.', 'statut' => $data['statut']]);
    }

    // ─── PATCH /api/admin/vehicules/{vehicule}/statut ─────────────────────────
    // Approuve ou rejette un véhicule
    public function moderateVehicule(Request $request, Vehicule $vehicule)
    {
        $data = $request->validate([
            'statut' => 'required|in:approved,rejected,pending',
        ]);

        $vehicule->update(['statut' => $data['statut']]);

        return response()->json(['message' => 'Statut mis à jour.', 'statut' => $data['statut']]);
    }

    // ─── GET /api/admin/activites ─────────────────────────────────────────────
    // Retourne toutes les activités avec le nom du propriétaire
    public function activites()
    {
        $activites = Activite::with('proprietaire:id,name')
            ->latest()
            ->get()
            ->map(fn($a) => $this->formatActivite($a));

        return response()->json($activites);
    }

    // ── Helper : formate une activité pour les réponses admin ─────────────────
    private function formatActivite(Activite $a): array
    {
        return [
            'id'           => $a->id,
            'titre'        => $a->titre,
            'ville'        => $a->ville,
            'lieu'         => $a->lieu,
            'prix'         => $a->prix,
            'duree'        => $a->duree,
            'categorie'    => $a->categorie,
            'difficulte'   => $a->difficulte,
            'description'  => $a->description,
            'image'        => $a->image,
            'statut'       => $a->statut ?? 'pending',
            'proprietaire' => $a->proprietaire?->name ?? 'Admin',
            'created_at'   => $a->created_at,
        ];
    }

    // ─── PATCH /api/admin/activites/{activite}/statut ─────────────────────────
    // Approuve ou rejette une activité
    public function moderateActivite(Request $request, Activite $activite)
    {
        $data = $request->validate([
            'statut' => 'required|in:approved,rejected,pending',
        ]);

        $activite->update(['statut' => $data['statut']]);

        return response()->json(['message' => 'Statut mis à jour.', 'statut' => $data['statut']]);
    }

    // ─── POST /api/admin/activites ────────────────────────────────────────────
    // Crée une nouvelle activité (directement approuvée, créée par l'admin)
    public function storeActivite(Request $request)
    {
        $data = $request->validate([
            'titre'       => 'required|string|max:255',
            'ville'       => 'required|string|max:255',
            'lieu'        => 'required|string|max:255',
            'prix'        => 'required|numeric|min:0',
            'duree'       => 'required|string|max:100',
            'categorie'   => 'required|string',
            'difficulte'  => 'required|in:Facile,Moyen,Difficile',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'horaires'    => 'nullable|array',
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('activites', 'public');
        } else {
            unset($data['image']);
        }

        $data['statut'] = 'approved';

        $activite = $request->user()->activites()->create($data);
        $activite->load('proprietaire:id,name');

        return response()->json($this->formatActivite($activite), 201);
    }

    // ─── PUT /api/admin/activites/{activite} ──────────────────────────────────
    // Modifie une activité — envoyée via POST + _method=PUT (multipart/form-data)
    public function updateActivite(Request $request, Activite $activite)
    {
        $data = $request->validate([
            'titre'       => 'sometimes|string|max:255',
            'ville'       => 'sometimes|string|max:255',
            'lieu'        => 'sometimes|string|max:255',
            'prix'        => 'sometimes|numeric|min:0',
            'duree'       => 'sometimes|string|max:100',
            'categorie'   => 'sometimes|string',
            'difficulte'  => 'sometimes|in:Facile,Moyen,Difficile',
            'description' => 'nullable|string',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'horaires'    => 'nullable|array',
        ]);

        if ($request->hasFile('image')) {
            // Supprimer l'ancienne image si elle existe
            $rawImage = $activite->getRawOriginal('image');
            if ($rawImage) {
                Storage::disk('public')->delete($rawImage);
            }
            $data['image'] = $request->file('image')->store('activites', 'public');
        } else {
            unset($data['image']); // Ne pas écraser si aucun nouveau fichier
        }

        $activite->update($data);
        $activite->load('proprietaire:id,name');

        return response()->json($this->formatActivite($activite));
    }

    // ─── DELETE /api/admin/activites/{activite} ───────────────────────────────
    // Supprime définitivement une activité et son image stockée
    public function deleteActivite(Activite $activite)
    {
        $rawImage = $activite->getRawOriginal('image');
        if ($rawImage) {
            Storage::disk('public')->delete($rawImage);
        }

        $activite->delete();

        return response()->json(['message' => 'Activité supprimée.']);
    }
}
