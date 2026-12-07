<?php

it('limite les inscriptions à 10 par heure et par adresse IP', function () {
    foreach (range(1, 10) as $i) {
        $this->postJson('/api/v1/auth/register', ['email' => "essai{$i}@example.com"])
            ->assertUnprocessable();
    }

    $this->postJson('/api/v1/auth/register', ['email' => 'onzieme@example.com'])
        ->assertStatus(429);
});
