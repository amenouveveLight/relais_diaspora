<?php

use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Cache;

const URL_DEMANDER_OTP = '/api/v1/auth/otp/request';

beforeEach(function () {
    Cache::flush();
});

it('crée un code haché et l\'envoie', function () {
    $envoyeur = Mockery::mock(EnvoyeurCodeOtp::class);
    $envoyeur->shouldReceive('envoyer')->once();
    $this->app->instance(EnvoyeurCodeOtp::class, $envoyeur);

    $utilisateur = Utilisateur::factory()->create();

    $this->postJson(URL_DEMANDER_OTP, ['email' => $utilisateur->email])->assertStatus(202);

    $otp = $utilisateur->codesOtp()->first();
    expect($otp)->not->toBeNull()
        ->and($otp->code_hash)->not->toMatch('/^\d{6}$/')
        ->and($otp->tentatives)->toBe(0);
});

it('répond pareil pour un email inconnu et n\'envoie rien', function () {
    $envoyeur = Mockery::mock(EnvoyeurCodeOtp::class);
    $envoyeur->shouldNotReceive('envoyer');
    $this->app->instance(EnvoyeurCodeOtp::class, $envoyeur);

    $this->postJson(URL_DEMANDER_OTP, ['email' => 'inconnu@example.com'])->assertStatus(202);
});

it('invalide l\'ancien code quand un nouveau est demandé', function () {
    $utilisateur = Utilisateur::factory()->create();

    $this->postJson(URL_DEMANDER_OTP, ['email' => $utilisateur->email])->assertStatus(202);
    $this->postJson(URL_DEMANDER_OTP, ['email' => $utilisateur->email])->assertStatus(202);

    expect($utilisateur->codesOtp()->whereNull('utilise_le')->count())->toBe(1)
        ->and($utilisateur->codesOtp()->count())->toBe(2);
});

it('limite à 3 demandes par heure et par email', function () {
    $payload = ['email' => 'rafale-'.uniqid().'@example.com'];

    foreach (range(1, 3) as $essai) {
        $this->postJson(URL_DEMANDER_OTP, $payload)->assertStatus(202);
    }

    $this->postJson(URL_DEMANDER_OTP, $payload)->assertStatus(429);
});

it('révoque le token à la déconnexion', function () {
    $utilisateur = Utilisateur::factory()->create();
    $token = $utilisateur->createToken('web')->plainTextToken;

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

    expect($utilisateur->tokens()->count())->toBe(0);
});

it('refuse la déconnexion sans token', function () {
    $this->postJson('/api/v1/auth/logout')->assertStatus(401);
});
