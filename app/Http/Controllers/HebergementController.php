<?php

namespace App\Http\Controllers;

use App\Models\Hebergement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class HebergementController extends Controller
{
    // ─── Public: GET /api/hebergements ───────────────────────────────────────
    public function index(Request $request)
    {
        $query = Hebergement::query();

        if ($request->filled('type'))         $query->where('type', $request->type);
        if ($request->filled('en_vedette'))   $query->where('en_vedette', (bool) $request->en_vedette);
        if ($request->filled('prix_max'))     $query->where('prix_par_nuit', '<=', $request->prix_max);
        if ($request->filled('nb_voyageurs')) $query->where('nb_voyageurs', '>=', $request->nb_voyageurs);

        $query->where('statut', 'approved');

        return response()->json(
            $query->latest()->get()->map(fn($h) => $this->formatIndex($h))
        )->header('Cache-Control', 'public, max-age=300');
    }

    // ─── Public: GET /api/hebergements/{id} ──────────────────────────────────
    public function show(Hebergement $hebergement)
    {
        $hebergement->load(['proprietaire:id,name,email', 'images']);

        $avis = \App\Models\Avis::whereHas('reservation', function ($q) use ($hebergement) {
            $q->where('type', 'hebergement')->where('item_id', $hebergement->id);
        })->latest()->get()->map(fn($a) => [
            'auteur'      => $a->auteur ?? 'Anonyme',
            'note'        => (float) $a->note,
            'commentaire' => $a->commentaire,
            'date'        => $a->created_at?->toDateString() ?? '',
        ]);

        $data          = $this->formatFull($hebergement);
        $data['avis']  = $avis;

        return response()->json($data);
    }

    // ─── Owner: POST /api/hebergements ───────────────────────────────────────
    public function store(Request $request)
    {
        $data = $request->validate([
            'titre'          => 'required|string|max:255',
            'adresse'        => 'required|string|max:255',
            'prix_par_nuit'  => 'required|numeric|min:0',
            'type'           => 'required|string',
            'lits'           => 'required|integer|min:1',
            'salles_de_bain' => 'required|integer|min:1',
            'nb_voyageurs'   => 'required|integer|min:1',
            'description'    => 'nullable|string',
            'equipements'    => 'nullable|array',
            'images'         => 'nullable|array',
            'images.*'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $files = $request->hasFile('images') ? $request->file('images') : [];
        unset($data['images']);

        if ($files) {
            $data['image'] = $files[0]->store('hebergements', 'public');
        }

        $hebergement = $request->user()->hebergements()->create($data);

        foreach ($files as $i => $file) {
            $path = ($i === 0) ? $data['image'] : $file->store('hebergements', 'public');
            $hebergement->images()->create(['path' => $path, 'ordre' => $i]);
        }

        return response()->json($this->formatFull($hebergement->load('images')), 201);
    }

    // ─── Owner: PUT /api/hebergements/{id} ───────────────────────────────────
    public function update(Request $request, Hebergement $hebergement)
    {
        if ($request->user()->id !== $hebergement->user_id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $data = $request->validate([
            'titre'          => 'sometimes|string|max:255',
            'adresse'        => 'sometimes|string|max:255',
            'prix_par_nuit'  => 'sometimes|numeric|min:0',
            'type'           => 'sometimes|string',
            'lits'           => 'sometimes|integer|min:1',
            'salles_de_bain' => 'sometimes|integer|min:1',
            'nb_voyageurs'   => 'sometimes|integer|min:1',
            'description'    => 'nullable|string',
            'equipements'    => 'nullable|array',
            'images'         => 'nullable|array',
            'images.*'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        unset($data['images']);

        if ($request->hasFile('images')) {
            // Delete old images from disk and table
            foreach ($hebergement->images as $img) {
                Storage::disk('public')->delete($img->path);
            }
            $hebergement->images()->delete();

            $files = $request->file('images');
            $data['image'] = $files[0]->store('hebergements', 'public');
            $hebergement->update($data);

            foreach ($files as $i => $file) {
                $path = ($i === 0) ? $data['image'] : $file->store('hebergements', 'public');
                $hebergement->images()->create(['path' => $path, 'ordre' => $i]);
            }
        } else {
            $hebergement->update($data);
        }

        return response()->json($this->formatFull($hebergement->load('images')));
    }

    // ─── Owner: DELETE /api/hebergements/{id} ────────────────────────────────
    public function destroy(Request $request, Hebergement $hebergement)
    {
        if ($request->user()->id !== $hebergement->user_id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $hebergement->load('images');
        foreach ($hebergement->images as $img) {
            Storage::disk('public')->delete($img->path);
        }
        if ($hebergement->image && !str_starts_with($hebergement->image, 'http')) {
            Storage::disk('public')->delete($hebergement->image);
        }

        $hebergement->delete();

        return response()->json(['message' => 'Hébergement supprimé.']);
    }

    // ─── Owner: GET /api/my/hebergements ─────────────────────────────────────
    public function myListings(Request $request)
    {
        $hebergements = Hebergement::where('user_id', $request->user()->id)
            ->with('images')
            ->latest()
            ->get()
            ->map(fn($h) => $this->formatFull($h));

        return response()->json($hebergements);
    }

    // ─── Public: GET /api/hebergements/{id}/indisponibilites ─────────────────
    public function indisponibilites(Hebergement $hebergement)
    {
        $intervals = \App\Models\Reservation::where('type', 'hebergement')
            ->where('item_id', $hebergement->id)
            ->where('statut', 'confirmee')
            ->where('date_fin', '>=', now()->toDateString())
            ->select('date_debut', 'date_fin')
            ->get();

        return response()->json($intervals);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function toUrl(?string $path): ?string
    {
        if (!$path) return null;
        return str_starts_with($path, 'http') ? $path : asset('storage/' . $path);
    }

    // Lightweight format for the public listing page (no images array)
    private function formatIndex(Hebergement $h): array
    {
        return [
            'id'             => $h->id,
            'titre'          => $h->titre,
            'adresse'        => $h->adresse,
            'prix_par_nuit'  => $h->prix_par_nuit,
            'type'           => $h->type,
            'lits'           => $h->lits,
            'salles_de_bain' => $h->salles_de_bain,
            'nb_voyageurs'   => $h->nb_voyageurs,
            'image'          => $this->toUrl($h->image),
            'en_vedette'     => $h->en_vedette,
            'note'           => $h->note  ?? 0,
            'nb_avis'        => $h->nb_avis ?? 0,
        ];
    }

    // Full format for show(), store(), update(), myListings()
    private function formatFull(Hebergement $h): array
    {
        $imageUrls = $h->relationLoaded('images')
            ? $h->images->map(fn($img) => $this->toUrl($img->path))->values()->toArray()
            : [];

        $primary = count($imageUrls) > 0 ? $imageUrls[0] : $this->toUrl($h->image);

        return [
            'id'             => $h->id,
            'user_id'        => $h->user_id,
            'titre'          => $h->titre,
            'adresse'        => $h->adresse,
            'prix_par_nuit'  => $h->prix_par_nuit,
            'type'           => $h->type,
            'lits'           => $h->lits,
            'salles_de_bain' => $h->salles_de_bain,
            'nb_voyageurs'   => $h->nb_voyageurs,
            'description'    => $h->description,
            'image'          => $primary,
            'images'         => $imageUrls,
            'equipements'    => $h->equipements ?? [],
            'statut'         => $h->statut ?? 'pending',
            'note'           => $h->note  ?? 0,
            'nb_avis'        => $h->nb_avis ?? 0,
            'en_vedette'     => $h->en_vedette,
        ];
    }
}
