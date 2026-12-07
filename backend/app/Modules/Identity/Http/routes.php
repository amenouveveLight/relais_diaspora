<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Routes du module Identity : le préfixe /api/v1 est posé par le ServiceProvider.

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'inscrire'])->middleware('throttle:inscription');
    Route::post('login', [AuthController::class, 'connecter'])->middleware('throttle:connexion');
    Route::post('otp/request', [AuthController::class, 'demanderOtp'])->middleware('throttle:otp-demande');
    Route::post('otp/verify', [AuthController::class, 'verifierOtp'])->middleware('throttle:otp');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [AuthController::class, 'moi']);
        Route::post('logout', [AuthController::class, 'logout']);
    });
});
