<?php

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Route::middleware(['api', 'auth:sanctum', 'role:RESPONSABLE'])
        ->get('/api/v1/_test/role', fn () => response()->json(['ok' => true]));
});

it('refuse l\'accès sans jeton', function () {
    $this->getJson('/api/v1/_test/role')->assertStatus(401);
});

it('refuse un client sur une route de responsable', function () {
    Sanctum::actingAs(Utilisateur::factory()->create(['role' => 'CLIENT']));

    $this->getJson('/api/v1/_test/role')->assertStatus(403);
});

it('refuse un intervenant sur une route de responsable', function () {
    Sanctum::actingAs(Utilisateur::factory()->create(['role' => 'INTERVENANT']));

    $this->getJson('/api/v1/_test/role')->assertStatus(403);
});

it('autorise un responsable', function () {
    Sanctum::actingAs(Utilisateur::factory()->create(['role' => 'RESPONSABLE']));

    $this->getJson('/api/v1/_test/role')->assertOk();
});
