<?php

namespace App\Http\Controllers;

use App\Models\Vehicule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class VehiculeController extends Controller
{
    // ─── Public: GET /api/vehicules ──────────────────────────────────────────
    public function index(Request $request)
    {
        $query = Vehicule::query();

        if ($request->filled('type'))         $query->where('type', $request->type);
        if ($request->filled('en_vedette'))   $query->where('en_vedette', (bool) $request->en_vedette);
        if ($request->filled('prix_max'))     $query->where('prix_par_jour', '<=', $request->prix_max);
        if ($request->filled('transmission')) $query->where('transmission', $request->transmission);
        if ($request->filled('carburant'))    $query->where('carburant', $request->carburant);

        $query->where('statut', 'approved');

        return response()->json(
            $query->latest()->get()->map(fn($v) => $this->formatIndex($v))
        )->header('Cache-Control', 'public, max-age=300');
    }

    // ─── Public: GET /api/vehicules/{id} ─────────────────────────────────────
    public function show(Vehicule $vehicule)
    {
        $vehicule->load(['proprietaire:id,name,email', 'images']);

        $avis = \App\Models\Avis::whereHas('reservation', function ($q) use ($vehicule) {
            $q->where('type', 'vehicule')->where('item_id', $vehicule->id);
        })->latest()->get()->map(fn($a) => [
            'auteur'      => $a->auteur ?? 'Anonyme',
            'note'        => (float) $a->note,
            'commentaire' => $a->commentaire,
            'date'        => $a->created_at?->toDateString() ?? '',
        ]);

        $data         = $this->formatFull($vehicule);
        $data['avis'] = $avis;

        return response()->json($data);
    }

    // ─── Owner: POST /api/vehicules ──────────────────────────────────────────
    public function store(Request $request)
    {
        $data = $request->validate([
            'titre'         => 'required|string|max:255',
            'adresse'       => 'required|string|max:255',
            'prix_par_jour' => 'required|numeric|min:0',
            'type'          => 'required|string',
            'carburant'     => 'required|string',
            'transmission'  => 'required|string',
            'sieges'        => 'required|integer|min:1',
            'description'   => 'nullable|string',
            'options'       => 'nullable|array',
            'images'        => 'nullable|array',
            'images.*'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $files = $request->hasFile('images') ? $request->file('images') : [];
        unset($data['images']);

        if ($files) {
            $data['image'] = $files[0]->store('vehicules', 'public');
        }

        $vehicule = $request->user()->vehicules()->create($data);

        foreach ($files as $i => $file) {
            $path = ($i === 0) ? $data['image'] : $file->store('vehicules', 'public');
            $vehicule->images()->create(['path' => $path, 'ordre' => $i]);
        }

        return response()->json($this->formatFull($vehicule->load('images')), 201);
    }

    // ─── Owner: PUT /api/vehicules/{id} ──────────────────────────────────────
    public function update(Request $request, Vehicule $vehicule)
    {
        if ($request->user()->id !== $vehicule->user_id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $data = $request->validate([
            'titre'         => 'sometimes|string|max:255',
            'adresse'       => 'sometimes|string|max:255',
            'prix_par_jour' => 'sometimes|numeric|min:0',
            'type'          => 'sometimes|string',
            'carburant'     => 'sometimes|string',
            'transmission'  => 'sometimes|string',
            'sieges'        => 'sometimes|integer|min:1',
            'description'   => 'nullable|string',
            'options'       => 'nullable|array',
            'images'        => 'nullable|array',
            'images.*'      => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        unset($data['images']);

        if ($request->hasFile('images')) {
            foreach ($vehicule->images as $img) {
                Storage::disk('public')->delete($img->path);
            }
            $vehicule->images()->delete();

            $files = $request->file('images');
            $data['image'] = $files[0]->store('vehicules', 'public');
            $vehicule->update($data);

            foreach ($files as $i => $file) {
                $path = ($i === 0) ? $data['image'] : $file->store('vehicules', 'public');
                $vehicule->images()->create(['path' => $path, 'ordre' => $i]);
            }
        } else {
            $vehicule->update($data);
        }

        return response()->json($this->formatFull($vehicule->load('images')));
    }

    // ─── Owner: DELETE /api/vehicules/{id} ───────────────────────────────────
    public function destroy(Request $request, Vehicule $vehicule)
    {
        if ($request->user()->id !== $vehicule->user_id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $vehicule->load('images');
        foreach ($vehicule->images as $img) {
            Storage::disk('public')->delete($img->path);
        }
        if ($vehicule->image && !str_starts_with($vehicule->image, 'http')) {
            Storage::disk('public')->delete($vehicule->image);
        }

        $vehicule->delete();

        return response()->json(['message' => 'Véhicule supprimé.']);
    }

    // ─── Owner: GET /api/my/vehicules ────────────────────────────────────────
    public function myListings(Request $request)
    {
        $vehicules = Vehicule::where('user_id', $request->user()->id)
            ->with('images')
            ->latest()
            ->get()
            ->map(fn($v) => $this->formatFull($v));

        return response()->json($vehicules);
    }

    // ─── Public: GET /api/vehicules/{id}/indisponibilites ────────────────────
    public function indisponibilites(Vehicule $vehicule)
    {
        $intervals = \App\Models\Reservation::where('type', 'vehicule')
            ->where('item_id', $vehicule->id)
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

    private function formatIndex(Vehicule $v): array
    {
        return [
            'id'            => $v->id,
            'titre'         => $v->titre,
            'adresse'       => $v->adresse,
            'prix_par_jour' => $v->prix_par_jour,
            'type'          => $v->type,
            'carburant'     => $v->carburant,
            'transmission'  => $v->transmission,
            'sieges'        => $v->sieges,
            'image'         => $this->toUrl($v->image),
            'en_vedette'    => $v->en_vedette,
            'note'          => $v->note  ?? 0,
            'nb_avis'       => $v->nb_avis ?? 0,
        ];
    }

    private function formatFull(Vehicule $v): array
    {
        $imageUrls = $v->relationLoaded('images')
            ? $v->images->map(fn($img) => $this->toUrl($img->path))->values()->toArray()
            : [];

        $primary = count($imageUrls) > 0 ? $imageUrls[0] : $this->toUrl($v->image);

        return [
            'id'            => $v->id,
            'user_id'       => $v->user_id,
            'titre'         => $v->titre,
            'adresse'       => $v->adresse,
            'prix_par_jour' => $v->prix_par_jour,
            'type'          => $v->type,
            'carburant'     => $v->carburant,
            'transmission'  => $v->transmission,
            'sieges'        => $v->sieges,
            'description'   => $v->description,
            'image'         => $primary,
            'images'        => $imageUrls,
            'options'       => $v->options  ?? [],
            'statut'        => $v->statut   ?? 'pending',
            'note'          => $v->note     ?? 0,
            'nb_avis'       => $v->nb_avis  ?? 0,
            'en_vedette'    => $v->en_vedette,
        ];
    }
}
