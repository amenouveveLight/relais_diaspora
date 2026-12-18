<?php

use App\Modules\Messaging\Http\Controllers\MessageController;
use App\Modules\Messaging\Http\Middleware\AutoriserParticipantConversation;
use App\Modules\Moderation\Http\Middleware\AnalyserMessage;
use Illuminate\Support\Facades\Route;

// Routes du module Messaging : le préfixe /api/v1 est posé par le ServiceProvider.

Route::middleware('auth:sanctum')->group(function () {
    Route::get('demandes/{demande}/messages', [MessageController::class, 'index']);
    Route::post('demandes/{demande}/messages', [MessageController::class, 'store'])
        ->middleware([
            'throttle:20,1',
            AutoriserParticipantConversation::class,
            AnalyserMessage::class,
        ]);
});
