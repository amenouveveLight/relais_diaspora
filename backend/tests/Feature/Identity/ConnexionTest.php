<?php

use App\Modules\Identity\Application\Ports\EnvoyeurCodeOtp;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;

const MESSAGE_CONNEXION = 'Si les identifiants sont valides, un code a été envoyé.';

it('envoie un code quand le mot de passe est bon', function () {
    $utilisateur = Utilisateur::factory()->create(['mot_de_passe' => 'MotDePasse2026']);
    $this->mock(EnvoyeurCodeOtp::class, fn ($mock) => $mock->shouldReceive('envoyer')->once());

    $this->postJson('/api/v1/auth/login', ['email' => $utilisateur->email, 'mot_de_passe' => 'MotDePasse2026'])
        ->assertStatus(202)
        ->assertJsonPath('message', MESSAGE_CONNEXION);

    expect($utilisateur->codesOtp()->count())->toBe(1);
});

it('stocke le code haché et jamais en clair', function () {
    $utilisateur = Utilisateur::factory()->create(['mot_de_passe' => 'MotDePasse2026']);
    $codeEnvoye = null;

    $this->mock(EnvoyeurCodeOtp::class, function ($mock) use (&$codeEnvoye) {
        $mock->shouldReceive('envoyer')->once()->andReturnUsing(
            function ($destinataire, $code) use (&$codeEnvoye) {
                $codeEnvoye = $code;
            }
        );
    });

    $this->postJson('/api/v1/auth/login', ['email' => $utilisateur->email, 'mot_de_passe' => 'MotDePasse2026'])
        ->assertStatus(202);

    $otp = $utilisateur->codesOtp()->first();

    expect($codeEnvoye)->toMatch('/^\d{6}$/')
        ->and($otp->code_hash)->not->toBe($codeEnvoye)
        ->and(Hash::check($codeEnvoye, $otp->code_hash))->toBeTrue()
        ->and($otp->utilise_le)->toBeNull();
});

it("invalide l'ancien code quand un nouveau est émis", function () {
    $utilisateur = Utilisateur::factory()->create(['mot_de_passe' => 'MotDePasse2026']);
    $this->mock(EnvoyeurCodeOtp::class, fn ($mock) => $mock->shouldReceive('envoyer')->twice());

    $payload = ['email' => $utilisateur->email, 'mot_de_passe' => 'MotDePasse2026'];

    $this->postJson('/api/v1/auth/login', $payload)->assertStatus(202);
    $this->postJson('/api/v1/auth/login', $payload)->assertStatus(202);

    expect($utilisateur->codesOtp()->count())->toBe(2)
        ->and($utilisateur->codesOtp()->whereNull('utilise_le')->count())->toBe(1);
});

it("répond pareil et n'envoie rien quand le mot de passe est faux", function () {
    $utilisateur = Utilisateur::factory()->create(['mot_de_passe' => 'MotDePasse2026']);
    $this->mock(EnvoyeurCodeOtp::class, fn ($mock) => $mock->shouldNotReceive('envoyer'));

    $this->postJson('/api/v1/auth/login', ['email' => $utilisateur->email, 'mot_de_passe' => 'faux'])
        ->assertStatus(202)
        ->assertJsonPath('message', MESSAGE_CONNEXION);

    expect($utilisateur->codesOtp()->count())->toBe(0);
});

it('répond pareil pour un e-mail inconnu', function () {
    $this->mock(EnvoyeurCodeOtp::class, fn ($mock) => $mock->shouldNotReceive('envoyer'));

    $this->postJson('/api/v1/auth/login', ['email' => 'inconnu@example.com', 'mot_de_passe' => 'MotDePasse2026'])
        ->assertStatus(202)
        ->assertJsonPath('message', MESSAGE_CONNEXION);
});

it("n'envoie rien à un compte restreint", function () {
    $utilisateur = Utilisateur::factory()->create([
        'mot_de_passe' => 'MotDePasse2026',
        'statut' => StatutUtilisateur::Restreint,
    ]);
    $this->mock(EnvoyeurCodeOtp::class, fn ($mock) => $mock->shouldNotReceive('envoyer'));

    $this->postJson('/api/v1/auth/login', ['email' => $utilisateur->email, 'mot_de_passe' => 'MotDePasse2026'])
        ->assertStatus(202);
});

it('limite à 5 tentatives par minute et par e-mail', function () {
    $this->mock(EnvoyeurCodeOtp::class, fn ($mock) => $mock->shouldNotReceive('envoyer'));

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/login', ['email' => 'cible@example.com', 'mot_de_passe' => 'faux'])
            ->assertStatus(202);
    }

    $this->postJson('/api/v1/auth/login', ['email' => 'cible@example.com', 'mot_de_passe' => 'faux'])
        ->assertStatus(429);
});

it("n'expose aucune route qui émet un code sans mot de passe", function () {
    $this->postJson('/api/v1/auth/otp/request', ['email' => 'quelquun@example.com'])
        ->assertStatus(404);
});
