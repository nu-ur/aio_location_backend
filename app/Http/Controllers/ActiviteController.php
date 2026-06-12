<?php

namespace App\Http\Controllers;

use App\Models\Activite;
use Illuminate\Http\Request;

class ActiviteController extends Controller
{
    public function index(Request $request)
    {
        $query = Activite::with('proprietaire:id,name,email');

        if ($request->filled('categorie')) {
            $query->where('categorie', $request->categorie);
        }
        if ($request->filled('ville')) {
            $query->where('ville', $request->ville);
        }
        if ($request->filled('difficulte')) {
            $query->where('difficulte', $request->difficulte);
        }
        if ($request->filled('prix_max')) {
            $query->where('prix', '<=', $request->prix_max);
        }

        $query->where('statut', 'approved');

        return response()->json($query->latest()->get())
            ->header('Cache-Control', 'public, max-age=300');
    }

    public function show(Activite $activite)
    {
        return response()->json($activite->load('proprietaire:id,name,email'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'titre'      => 'required|string|max:255',
            'ville'      => 'required|string|max:255',
            'lieu'       => 'required|string|max:255',
            'prix'       => 'required|numeric|min:0',
            'duree'      => 'required|string',
            'categorie'  => 'required|string',
            'difficulte' => 'required|string',
            'description'=> 'nullable|string',
            'image'      => 'nullable|string',
            'horaires'   => 'nullable|array',
        ]);

        $activite = $request->user()->activites()->create($data);

        return response()->json($activite, 201);
    }

    public function update(Request $request, Activite $activite)
    {
        if ($request->user()->id !== $activite->user_id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $data = $request->validate([
            'titre'      => 'sometimes|string|max:255',
            'ville'      => 'sometimes|string|max:255',
            'lieu'       => 'sometimes|string|max:255',
            'prix'       => 'sometimes|numeric|min:0',
            'duree'      => 'sometimes|string',
            'categorie'  => 'sometimes|string',
            'difficulte' => 'sometimes|string',
            'description'=> 'nullable|string',
            'image'      => 'nullable|string',
            'horaires'   => 'nullable|array',
        ]);

        $activite->update($data);

        return response()->json($activite);
    }

    public function destroy(Request $request, Activite $activite)
    {
        if ($request->user()->id !== $activite->user_id) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $activite->delete();

        return response()->json(['message' => 'Activité supprimée.']);
    }

    public function myListings(Request $request)
    {
        $activites = Activite::where('user_id', $request->user()->id)->latest()->get();

        return response()->json($activites);
    }
}
