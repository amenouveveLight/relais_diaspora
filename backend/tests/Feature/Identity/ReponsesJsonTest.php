<?php

it('répond 401 en JSON même sans en-tête Accept', function () {
    $this->get('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('répond 404 en JSON pour une route inconnue', function () {
    $this->get('/api/v1/inconnue')
        ->assertNotFound()
        ->assertJsonStructure(['message']);
});
