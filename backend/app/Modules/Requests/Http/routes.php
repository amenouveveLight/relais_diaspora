<?php

use App\Modules\Requests\Http\Controllers\DemandeController;
use App\Modules\Requests\Http\Controllers\OffreController;
use Illuminate\Support\Facades\Route;

// Routes du module Requests : le préfixe /api/v1 est posé par le ServiceProvider.

Route::middleware('auth:sanctum')->group(function () {
    Route::get('demandes', [DemandeController::class, 'index']);
    Route::post('demandes', [DemandeController::class, 'store'])->middleware('role:CLIENT');
    Route::post('demandes/{demande}/annuler', [DemandeController::class, 'annuler'])->middleware('role:CLIENT');
    Route::post('demandes/{demande}/offres', [OffreController::class, 'store'])->middleware('role:INTERVENANT');
    Route::get('demandes/{demande}/offres', [OffreController::class, 'index'])->middleware('role:CLIENT');
    Route::post('offres/{offre}/accepter', [OffreController::class, 'accepter'])->middleware('role:CLIENT');
    Route::post('offres/{offre}/retirer', [OffreController::class, 'retirer'])->middleware('role:INTERVENANT');
    Route::get('demandes/{demande}', [DemandeController::class, 'show']);
});
