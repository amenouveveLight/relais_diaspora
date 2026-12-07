<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use App\Modules\Identity\Http\Controllers\ValidationIntervenantController;
use Illuminate\Support\Facades\Route;

// Routes du module Identity : le préfixe /api/v1 est posé par le ServiceProvider.

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'inscrire'])->middleware('throttle:inscription');
    Route::post('login', [AuthController::class, 'connecter'])->middleware('throttle:connexion');
    Route::post('otp/verify', [AuthController::class, 'verifierOtp'])->middleware('throttle:otp');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'moi']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});

Route::prefix('admin')->middleware(['auth:sanctum', 'role:RESPONSABLE'])->group(function () {
    Route::patch('intervenants/{profil}/validation', [ValidationIntervenantController::class, 'decider']);
});
