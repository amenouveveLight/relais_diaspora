<?php

use App\Modules\Moderation\Http\Controllers\ModerationController;
use Illuminate\Support\Facades\Route;

// Routes du module Moderation : le préfixe /api/v1 est posé par le ServiceProvider.

Route::middleware(['auth:sanctum', 'role:RESPONSABLE'])->group(function () {
    Route::get('moderation/detections', [ModerationController::class, 'indexDetections']);
    Route::get('moderation/restrictions', [ModerationController::class, 'indexRestrictions']);
    Route::post('moderation/restrictions/{utilisateurId}/lever', [ModerationController::class, 'leverRestriction']);
    Route::get('moderation/statistiques', [ModerationController::class, 'statistiques']);
});
