<?php

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Cache;

const URL_VERIFIER_OTP = '/api/v1/otp/verify';

beforeEach(function () {
    Cache::flush();
});

it('refuse un code faux avec un message générique', function () {

    $utilisateur = Utilisateur::factory()->create();

    $this->postJson(URL_VERIFIER_OTP, [
        'email' => $utilisateur->email,
        'code' => '000000',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');
});

it('répond de la même façon pour un email inconnu', function () {
    $this->postJson(URL_VERIFIER_OTP, [
        'email' => 'inconnu@example.com',
        'code' => '000000',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');
});

it('bloque après 5 essais sur le même email', function () {
    $payload = ['email' => 'rafale@example.com', 'code' => '000000'];

    foreach (range(1, 5) as $essai) {
        $this->postJson(URL_VERIFIER_OTP, $payload)->assertStatus(422);
    }

    $this->postJson(URL_VERIFIER_OTP, $payload)->assertStatus(429);
});
