<?php

use App\Modules\Identity\Http\Resources\UtilisateurPublicResource;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Laravel\Sanctum\Sanctum;

it('refuse /auth/me sans jeton', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

it('renvoie ses propres coordonnées à la personne connectée', function () {
    $utilisateur = Utilisateur::factory()->create();
    Sanctum::actingAs($utilisateur);

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.email', $utilisateur->email)
        ->assertJsonPath('data.telephone', $utilisateur->telephone);
});

it('n\'expose que l\'identifiant et le pseudonyme aux autres utilisateurs', function () {
    $utilisateur = Utilisateur::factory()->create();

    $json = (new UtilisateurPublicResource($utilisateur))->toArray(request());

    expect(array_keys($json))->toBe(['id', 'pseudonyme'])
        ->and(json_encode($json))->not->toContain($utilisateur->email)
        ->and(json_encode($json))->not->toContain($utilisateur->telephone)
        ->and(json_encode($json))->not->toContain($utilisateur->nom);
});
