<?php

use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\CodeOtp;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

const URL_VERIFIER_OTP = '/api/v1/auth/otp/verify';

beforeEach(function () {
    Cache::flush();
});

function creerOtp(Utilisateur $utilisateur, array $surcharges = []): CodeOtp
{
    return CodeOtp::create(array_merge([
        'utilisateur_id' => $utilisateur->id_utilisateur,
        'finalite' => 'CONNEXION',
        'code_hash' => Hash::make('123456'),
        'expire_le' => now()->addMinutes(5),
        'tentatives' => 0,
    ], $surcharges));
}

function verifier(Utilisateur $utilisateur, string $code): TestResponse
{
    return test()->postJson(URL_VERIFIER_OTP, [
        'email' => $utilisateur->email,
        'code' => $code,
    ]);
}

function verifierSansEmail(Utilisateur $utilisateur, string $code): TestResponse
{
    return test()->postJson(URL_VERIFIER_OTP, [
        'code' => $code,
    ]);
}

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

it('connecte avec un code valide et consomme le code', function () {
    $utilisateur = Utilisateur::factory()->create();
    $otp = creerOtp($utilisateur);

    verifier($utilisateur, '123456')
        ->assertOk()
        ->assertJsonStructure(['token']);

    expect($otp->fresh()->utilise_le)->not->toBeNull();
});

it('incrémente les tentatives après un code faux', function () {
    $utilisateur = Utilisateur::factory()->create();
    $otp = creerOtp($utilisateur);

    verifier($utilisateur, '000000')->assertStatus(422);

    expect($otp->fresh()->tentatives)->toBe(1);
});

it('refuse un code expiré même s\'il est bon', function () {
    $utilisateur = Utilisateur::factory()->create();
    creerOtp($utilisateur, ['expire_le' => now()->subMinute()]);

    verifier($utilisateur, '123456')->assertStatus(422);
});

it('refuse de rejouer un code déjà utilisé', function () {
    $utilisateur = Utilisateur::factory()->create();
    creerOtp($utilisateur);

    verifier($utilisateur, '123456')->assertOk();
    verifier($utilisateur, '123456')->assertStatus(422);
});

it('refuse le bon code quand le plafond de tentatives est atteint', function () {
    $utilisateur = Utilisateur::factory()->create();
    creerOtp($utilisateur, ['tentatives' => 5]);

    verifier($utilisateur, '123456')->assertStatus(422);
});

it('invalide les anciens codes après une connexion réussie', function () {
    $utilisateur = Utilisateur::factory()->create();
    creerOtp($utilisateur, ['code_hash' => Hash::make('111111')]);
    creerOtp($utilisateur);

    verifier($utilisateur, '123456')->assertOk();
    verifier($utilisateur, '111111')->assertStatus(422);
});

it('refuse le code d\'un autre utilisateur', function () {
    $proprietaire = Utilisateur::factory()->create();
    $autre = Utilisateur::factory()->create();
    creerOtp($proprietaire);

    verifier($autre, '123456')->assertStatus(422);
});

it('refuse la connexion à un compte restreint', function () {
    $utilisateur = Utilisateur::factory()->create(['statut' => StatutUtilisateur::Restreint]);
    creerOtp($utilisateur);

    verifier($utilisateur, '123456')->assertStatus(422);
});
