<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\Hash;

function donneesInscription(array $surcharge = []): array
{
    static $n = 0;
    $n++;

    return array_merge([
        'nom' => "Personne {$n}",
        'pseudonyme' => "pseudo_{$n}",
        'email' => "inscrit{$n}@example.com",
        'telephone' => '+22890000000',
        'mot_de_passe' => 'MotDePasse2026',
        'mot_de_passe_confirmation' => 'MotDePasse2026',
        'politique_acceptee' => true,
        'role' => 'CLIENT',
    ], $surcharge);
}

it('inscrit un client et trace l\'acceptation de la politique', function () {
    $donnees = donneesInscription();

    $this->postJson('/api/v1/auth/register', $donnees)
        ->assertCreated()
        ->assertJsonPath('data.pseudonyme', $donnees['pseudonyme'])
        ->assertJsonPath('data.role', 'CLIENT');

    $utilisateur = Utilisateur::where('email', $donnees['email'])->firstOrFail();

    expect($utilisateur->role)->toBe(Role::Client)
        ->and($utilisateur->statut)->toBe(StatutUtilisateur::Actif)
        ->and($utilisateur->politique_acceptee_le)->not->toBeNull()
        ->and(Hash::check('MotDePasse2026', $utilisateur->mot_de_passe))->toBeTrue();
});

it('crée un profil en attente de validation pour un intervenant', function () {
    $donnees = donneesInscription(['role' => 'INTERVENANT', 'type_intervenant' => 'LIVREUR']);

    $this->postJson('/api/v1/auth/register', $donnees)
        ->assertCreated()
        ->assertJsonPath('data.validation_intervenant', 'EN_ATTENTE');

    $this->assertDatabaseHas('profils_intervenant', [
        'type_intervenant' => 'LIVREUR',
        'statut_validation' => 'EN_ATTENTE',
    ]);
});

it('refuse de choisir le rôle :dataset à l\'inscription', function (string $role) {
    $this->postJson('/api/v1/auth/register', donneesInscription(['role' => $role]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('role');

    $this->assertDatabaseCount('utilisateurs', 0);
})->with(['RESPONSABLE', 'ADMINISTRATEUR']);

it('ignore une tentative d\'imposer le statut', function () {
    $donnees = donneesInscription(['statut' => 'SUPPRIME']);

    $this->postJson('/api/v1/auth/register', $donnees)->assertCreated();

    expect(Utilisateur::where('email', $donnees['email'])->firstOrFail()->statut)->toBe(StatutUtilisateur::Actif);
});

it('refuse l\'inscription sans acceptation de la politique', function () {
    $this->postJson('/api/v1/auth/register', donneesInscription(['politique_acceptee' => false]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('politique_acceptee');
});

it('exige le type pour un intervenant et l\'interdit pour un client', function () {
    $this->postJson('/api/v1/auth/register', donneesInscription(['role' => 'INTERVENANT']))
        ->assertJsonValidationErrors('type_intervenant');

    $this->postJson('/api/v1/auth/register', donneesInscription(['type_intervenant' => 'LIVREUR']))
        ->assertJsonValidationErrors('type_intervenant');
});

it('refuse un e-mail ou un pseudonyme déjà pris', function () {
    $existant = Utilisateur::factory()->create();

    $this->postJson('/api/v1/auth/register', donneesInscription(['email' => $existant->email]))
        ->assertJsonValidationErrors('email');

    $this->postJson('/api/v1/auth/register', donneesInscription(['pseudonyme' => $existant->pseudonyme]))
        ->assertJsonValidationErrors('pseudonyme');
});

it('refuse le pseudonyme :dataset qui ressemble à un contact', function (string $pseudonyme) {
    $this->postJson('/api/v1/auth/register', donneesInscription(['pseudonyme' => $pseudonyme]))
        ->assertJsonValidationErrors('pseudonyme');
})->with(['90123456', 'kofi@gmail.com', 'kofi 90 12']);

it('refuse un pseudonyme demandant le contact du responsable', function () {
    $this->postJson('/api/v1/auth/register', donneesInscription(['pseudonyme' => 'manager_contact']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('pseudonyme');
});

it('refuse un mot de passe trop faible ou non confirmé', function () {
    $this->postJson('/api/v1/auth/register', donneesInscription(['mot_de_passe' => 'court1', 'mot_de_passe_confirmation' => 'court1']))
        ->assertJsonValidationErrors('mot_de_passe');

    $this->postJson('/api/v1/auth/register', donneesInscription(['mot_de_passe_confirmation' => 'autre']))
        ->assertJsonValidationErrors('mot_de_passe');
});
