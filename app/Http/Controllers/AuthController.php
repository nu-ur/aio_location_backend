<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // POST /api/register
    public function register(Request $request)
    {
        // 1. Validate the incoming data
        $data = $request->validate([
            'name'              => 'required|string|max:255',
            'email'             => 'required|email|unique:users,email',
            'password'          => 'required|string|min:6',
            'role'              => 'required|in:traveller,owner,admin',
            'type_proprietaire' => 'nullable|string',
        ]);

        // 2. Create the user (password is auto-hashed by the model cast)
        $user = User::create($data);

        // 3. Generate an API token for the user
        $token = $user->createToken('auth-token')->plainTextToken;

        // 4. Return user + token
        return response()->json([
            'user'  => $user,
            'token' => $token,
        ], 201);
    }

    // POST /api/login
    public function login(Request $request)
    {
        // 1. Validate email and password
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // 2. Find the user by email
        $user = User::where('email', $data['email'])->first();

        // 3. Check if user exists and password is correct
        if (!$user || !Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email ou mot de passe incorrect.'],
            ]);
        }

        // 4. Check if the account is suspended
        if ($user->statut === 'suspended') {
            throw ValidationException::withMessages([
                'email' => ['Votre compte a été suspendu. Contactez le support.'],
            ]);
        }

        // 4. Delete old tokens and create a fresh one
        $user->tokens()->delete();
        $token = $user->createToken('auth-token')->plainTextToken;

        // 5. Return user + token
        return response()->json([
            'user'  => $user,
            'token' => $token,
        ]);
    }

    // POST /api/logout  (requires auth)
    public function logout(Request $request)
    {
        // Revoke the token used for this request
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }

    // GET /api/me  (requires auth)
    public function me(Request $request)
    {
        // Return the currently authenticated user
        return response()->json($request->user());
    }
}
