<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\Message;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function index(Request $request, Discussion $discussion)
    {
        $user = $request->user();

        if ($discussion->email_voyageur !== $user->email && $discussion->email_proprietaire !== $user->email) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        Message::where('discussion_id', $discussion->id)
            ->where('email_expediteur', '!=', $user->email)
            ->update(['lu' => true]);

        return response()->json($discussion->messages()->oldest()->get());
    }

    public function store(Request $request, Discussion $discussion)
    {
        $user = $request->user();

        if ($discussion->email_voyageur !== $user->email && $discussion->email_proprietaire !== $user->email) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        $data = $request->validate([
            'contenu' => 'required|string',
        ]);

        $expediteur = $user->email === $discussion->email_proprietaire ? 'proprietaire' : 'voyageur';

        $message = Message::create([
            'discussion_id'   => $discussion->id,
            'expediteur'      => $expediteur,
            'email_expediteur'=> $user->email,
            'nom_expediteur'  => $user->name,
            'contenu'         => $data['contenu'],
        ]);

        return response()->json($message, 201);
    }
}
