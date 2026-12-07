<?php

use App\Modules\Requests\Http\Controllers\DemandeController;
use App\Modules\Requests\Http\Controllers\OffreController;
use Illuminate\Support\Facades\Route;

// Routes du module Requests : le préfixe /api/v1 est posé par le ServiceProvider.

Route::middleware('auth:sanctum')->group(function () {
    Route::get('demandes', [DemandeController::class, 'index']);
    Route::post('demandes', [DemandeController::class, 'store'])->middleware('role:CLIENT');
    Route::post('demandes/{demande}/offres', [OffreController::class, 'store'])->middleware('role:INTERVENANT');
});
