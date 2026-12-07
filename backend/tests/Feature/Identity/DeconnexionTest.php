<?php

use App\Modules\Identity\Infrastructure\Models\Utilisateur;

it('révoque le token à la déconnexion', function () {
    $utilisateur = Utilisateur::factory()->create();
    $token = $utilisateur->createToken('web')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

    expect($utilisateur->tokens()->count())->toBe(0);
});

it('refuse la déconnexion sans token', function () {
    $this->postJson('/api/v1/auth/logout')->assertStatus(401);
});
