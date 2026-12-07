<?php

use App\Modules\Identity\Domain\StatutValidation;
use App\Modules\Identity\Domain\TypeIntervenant;
use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Laravel\Sanctum\Sanctum;

function profilEnAttente(): ProfilIntervenant
{
    $intervenant = Utilisateur::factory()->create(['role' => 'INTERVENANT']);

    return ProfilIntervenant::create([
        'utilisateur_id' => $intervenant->getKey(),
        'type_intervenant' => TypeIntervenant::cases()[0],
    ])->refresh();
}

function urlValidation(ProfilIntervenant $profil): string
{
    return '/api/v1/admin/intervenants/'.$profil->getKey().'/validation';
}

it('refuse sans jeton', function () {
    $this->patchJson(urlValidation(profilEnAttente()), ['decision' => 'VALIDE'])->assertStatus(401);
});

it('refuse un client', function () {
    Sanctum::actingAs(Utilisateur::factory()->create(['role' => 'CLIENT']));

    $this->patchJson(urlValidation(profilEnAttente()), ['decision' => 'VALIDE'])->assertStatus(403);
});

it('refuse un intervenant', function () {
    Sanctum::actingAs(Utilisateur::factory()->create(['role' => 'INTERVENANT']));

    $this->patchJson(urlValidation(profilEnAttente()), ['decision' => 'VALIDE'])->assertStatus(403);
});

it('permet à un responsable de valider', function () {
    $responsable = Utilisateur::factory()->create(['role' => 'RESPONSABLE']);
    Sanctum::actingAs($responsable);
    $profil = profilEnAttente();

    $this->patchJson(urlValidation($profil), ['decision' => 'VALIDE'])
        ->assertOk()
        ->assertJsonPath('statut_validation', 'VALIDE');

    $profil->refresh();
    expect($profil->statut_validation)->toBe(StatutValidation::Valide)
        ->and($profil->valide_par)->toBe($responsable->getKey())
        ->and($profil->valide_le)->not->toBeNull();
});

it('permet à un responsable de refuser', function () {
    Sanctum::actingAs(Utilisateur::factory()->create(['role' => 'RESPONSABLE']));
    $profil = profilEnAttente();

    $this->patchJson(urlValidation($profil), ['decision' => 'REFUSE'])
        ->assertOk()
        ->assertJsonPath('statut_validation', 'REFUSE');

    expect($profil->refresh()->statut_validation)->toBe(StatutValidation::Refuse);
});

it('refuse de décider deux fois', function () {
    $responsable = Utilisateur::factory()->create(['role' => 'RESPONSABLE']);
    Sanctum::actingAs($responsable);
    $profil = profilEnAttente();

    $this->patchJson(urlValidation($profil), ['decision' => 'VALIDE'])->assertOk();
    $this->patchJson(urlValidation($profil), ['decision' => 'REFUSE'])->assertStatus(409);

    expect($profil->refresh()->statut_validation)->toBe(StatutValidation::Valide);
});

it('refuse une décision invalide', function () {
    Sanctum::actingAs(Utilisateur::factory()->create(['role' => 'RESPONSABLE']));
    $profil = profilEnAttente();

    $this->patchJson(urlValidation($profil), ['decision' => 'EN_ATTENTE'])->assertStatus(422);
    $this->patchJson(urlValidation($profil), ['decision' => 'nimporte'])->assertStatus(422);
    $this->patchJson(urlValidation($profil), [])->assertStatus(422);
});
