<?php

use App\Modules\Identity\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Routes du module Identity : le préfixe /api/v1 est posé par le ServiceProvider.

Route::post('otp/verify', [AuthController::class, 'verifierOtp'])->middleware('throttle:otp');
Route::post('otp/request', [AuthController::class, 'demanderOtp'])->middleware('throttle:otp-demande');
Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
