<?php

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    Route::get('/api/v1/test-exceptions/forbidden', fn () => abort(403, 'Accès refusé'));
    Route::get('/api/v1/test-exceptions/authorization', function () {
        throw new AuthorizationException;
    });
    Route::get('/api/v1/test-exceptions/model-not-found', fn () => Utilisateur::query()->findOrFail(PHP_INT_MAX));
    Route::get('/api/v1/test-exceptions/rate-limited', fn () => response()->json(['ok' => true]))
        ->middleware('throttle:1,1');
    Route::get('/api/v1/test-exceptions/technical', function () {
        throw new RuntimeException('détail-interne-secret');
    });
});

it('retourne une erreur JSON 404 pour une route API inconnue', function () {
    $this->getJson('/api/v1/route-inconnue')
        ->assertNotFound()
        ->assertJsonStructure(['error']);
});

it('préserve le statut 403 de abort', function () {
    $this->getJson('/api/v1/test-exceptions/forbidden')
        ->assertForbidden()
        ->assertJsonPath('error', 'Accès refusé');
});

it('retourne 403 pour une AuthorizationException', function () {
    $this->getJson('/api/v1/test-exceptions/authorization')
        ->assertForbidden()
        ->assertJsonPath('error', 'Accès refusé');
});

it('convertit un ModelNotFound en réponse JSON 404', function () {
    $this->getJson('/api/v1/test-exceptions/model-not-found')
        ->assertNotFound()
        ->assertJsonPath('error', 'Ressource non trouvée');
});

it('préserve le statut 429 et le Retry-After du limiteur', function () {
    $this->getJson('/api/v1/test-exceptions/rate-limited')->assertOk();

    $this->getJson('/api/v1/test-exceptions/rate-limited')
        ->assertStatus(429)
        ->assertHeader('Retry-After');
});

it('masque le détail d’une exception technique dans une réponse 500', function () {
    $this->getJson('/api/v1/test-exceptions/technical')
        ->assertInternalServerError()
        ->assertJsonPath('error', 'Erreur serveur')
        ->assertDontSee('détail-interne-secret');
});
