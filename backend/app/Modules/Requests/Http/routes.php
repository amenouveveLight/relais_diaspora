<?php

use App\Modules\Requests\Http\Controllers\DemandeController;
use App\Modules\Requests\Http\Controllers\FichierController;
use App\Modules\Requests\Http\Controllers\MissionController;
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
    Route::get('demandes/{demande}/mission', [MissionController::class, 'showForDemande']);

    Route::middleware('role:INTERVENANT')->group(function () {
        Route::post('missions/{mission}/demarrer', [MissionController::class, 'demarrer']);
        Route::post('missions/{mission}/etapes', [MissionController::class, 'deposerEtape']);
        Route::post('missions/{mission}/en-route', [MissionController::class, 'mettreEnRoute']);
        Route::post('missions/{mission}/livrer', [MissionController::class, 'livrer']);
        Route::post('offres/{offre}/fichiers', [FichierController::class, 'deposerPourOffre']);
        Route::post('profil/piece', [FichierController::class, 'deposerPourProfil']);
    });

    Route::middleware('role:CLIENT')->group(function () {
        Route::get('missions/{mission}/code-remise', [MissionController::class, 'afficherCodeRemise']);
        Route::post('missions/{mission}/code-remise/regenerer', [MissionController::class, 'regenererCodeRemise']);
        Route::post('missions/{mission}/confirmer', [MissionController::class, 'confirmer']);
    });

    Route::post('missions/{mission}/annuler', [MissionController::class, 'annuler'])
        ->middleware('role:CLIENT,INTERVENANT');

    Route::get('fichiers/{fichier}', [FichierController::class, 'telecharger']);
});
