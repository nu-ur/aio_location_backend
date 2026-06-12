<?php

use App\Http\Controllers\ActiviteController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvisController;
use App\Http\Controllers\DiscussionController;
use App\Http\Controllers\HebergementController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\VehiculeController;
use Illuminate\Support\Facades\Route;

// ─── Public routes ────────────────────────────────────────────────────────────

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

Route::get('/hebergements',                              [HebergementController::class, 'index']);
Route::get('/hebergements/{hebergement}',                [HebergementController::class, 'show']);
Route::get('/hebergements/{hebergement}/indisponibilites',[HebergementController::class, 'indisponibilites']);

Route::get('/vehicules',                                 [VehiculeController::class, 'index']);
Route::get('/vehicules/{vehicule}',                      [VehiculeController::class, 'show']);
Route::get('/vehicules/{vehicule}/indisponibilites',     [VehiculeController::class, 'indisponibilites']);

Route::get('/activites',           [ActiviteController::class, 'index']);
Route::get('/activites/{activite}', [ActiviteController::class, 'show']);

Route::get('/avis',                [AvisController::class, 'index']);

// ─── Protected routes ─────────────────────────────────────────────────────────

Route::middleware('auth:sanctum')->group(function () {

    // Auth (all authenticated users)
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    // ── Owner-only routes ──────────────────────────────────────────────────────
    Route::middleware('role:owner,admin')->group(function () {

        // Hébergements
        Route::post('/hebergements',                [HebergementController::class, 'store']);
        Route::put('/hebergements/{hebergement}',   [HebergementController::class, 'update']);
        Route::delete('/hebergements/{hebergement}',[HebergementController::class, 'destroy']);
        Route::get('/my/hebergements',              [HebergementController::class, 'myListings']);

        // Véhicules
        Route::post('/vehicules',                   [VehiculeController::class, 'store']);
        Route::put('/vehicules/{vehicule}',         [VehiculeController::class, 'update']);
        Route::delete('/vehicules/{vehicule}',      [VehiculeController::class, 'destroy']);
        Route::get('/my/vehicules',                 [VehiculeController::class, 'myListings']);

        // Owner: confirm / reject / mark as done
        Route::patch('/reservations/{reservation}/statut', [ReservationController::class, 'updateStatut']);
    });

    // ── Traveller-only routes ──────────────────────────────────────────────────
    Route::middleware('role:traveller,admin')->group(function () {
        Route::post('/reservations', [ReservationController::class, 'store']);
        Route::post('/avis',         [AvisController::class, 'store']);
    });

    // ── Admin-only routes ──────────────────────────────────────────────────────
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        Route::get('/stats',                                    [AdminController::class, 'stats']);
        Route::get('/users',                                    [AdminController::class, 'users']);
        Route::patch('/users/{user}/role',                      [AdminController::class, 'updateRole']);
        Route::patch('/users/{user}/statut',                    [AdminController::class, 'toggleStatut']);
        Route::get('/listings',                                 [AdminController::class, 'listings']);
        Route::patch('/hebergements/{hebergement}/statut',      [AdminController::class, 'moderateHebergement']);
        Route::patch('/vehicules/{vehicule}/statut',            [AdminController::class, 'moderateVehicule']);
        Route::get('/activites',                                [AdminController::class, 'activites']);
        Route::post('/activites',                               [AdminController::class, 'storeActivite']);
        Route::put('/activites/{activite}',                     [AdminController::class, 'updateActivite']);
        Route::patch('/activites/{activite}/statut',            [AdminController::class, 'moderateActivite']);
        Route::delete('/activites/{activite}',                  [AdminController::class, 'deleteActivite']);
    });

    // ── All authenticated users ────────────────────────────────────────────────
    Route::get('/reservations',              [ReservationController::class, 'index']);
    Route::get('/reservations/{reservation}',[ReservationController::class, 'show']);
    // Traveller: cancel own reservation
    Route::patch('/reservations/{reservation}/annuler', [ReservationController::class, 'annulerParVoyageur']);
    // Traveller: mark reservation as paid (after owner confirms)
    Route::patch('/reservations/{reservation}/payer',   [ReservationController::class, 'marquerPaye']);

    Route::get('/discussions',               [DiscussionController::class, 'index']);
    Route::post('/discussions',              [DiscussionController::class, 'store']);
    Route::get('/discussions/{discussion}',  [DiscussionController::class, 'show']);

    Route::get('/discussions/{discussion}/messages',  [MessageController::class, 'index']);
    Route::post('/discussions/{discussion}/messages', [MessageController::class, 'store']);
});
