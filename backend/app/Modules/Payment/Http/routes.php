<?php

use App\Modules\Payment\Http\Controllers\LitigeController;
use App\Modules\Payment\Http\Controllers\PaiementController;
use App\Modules\Payment\Http\Controllers\WebhookPspController;
use Illuminate\Support\Facades\Route;

// Routes du module Payment : le préfixe /api/v1 est posé par le ServiceProvider.

Route::middleware('auth:sanctum')->group(function () {
    // Paiements
    Route::post('/paiements', [PaiementController::class, 'initier']);
    Route::post('/paiements/{paiement}/confirmer', [PaiementController::class, 'confirmer']);
    Route::post('/paiements/{paiement}/otp', [PaiementController::class, 'demanderOtp']);
    Route::post('/paiements/{paiement}/litiges', [PaiementController::class, 'ouvrirLitige']);

    // Litiges
    Route::post('/litiges/{litige}/resoudre', [LitigeController::class, 'resoudre']);
});

// Webhook PSP (sans authentification)
Route::post('/webhooks/psp', [WebhookPspController::class, 'traiter'])->name('api.payment.webhook');
