<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

function choixDemande(Utilisateur $client, array $surcharge = []): int
{
    return DB::table('demandes')->insertGetId(array_merge([
        'demandeur_id' => $client->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => 'Demande',
        'description' => 'Description',
        'lieu' => 'Lomé',
    ], $surcharge), 'id_demande');
}

function choixOffre(int $demandeId, array $surcharge = []): int
{
    return DB::table('offres')->insertGetId(array_merge([
        'demande_id' => $demandeId,
        'intervenant_id' => Utilisateur::factory()->role(Role::Intervenant)->create()->id_utilisateur,
        'proposition' => 'Je m\'en occupe',
        'montant' => 5000,
        'delai_jours' => 2,
    ], $surcharge), 'id_offre');
}

function statutOffre(int $offreId): string
{
    return DB::table('offres')->where('id_offre', $offreId)->value('statut');
}

function statutDemande(int $demandeId): string
{
    return DB::table('demandes')->where('id_demande', $demandeId)->value('statut');
}

it('retient l\'offre choisie, refuse les autres et attribue la demande', function () {
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);
    $demande = choixDemande($client);
    $choisie = choixOffre($demande);
    $autre = choixOffre($demande);
    $troisieme = choixOffre($demande);

    $this->postJson("/api/v1/offres/{$choisie}/accepter")
        ->assertOk()
        ->assertJsonPath('data.statut', 'RETENUE');

    expect(statutOffre($choisie))->toBe('RETENUE')
        ->and(statutOffre($autre))->toBe('REFUSEE')
        ->and(statutOffre($troisieme))->toBe('REFUSEE')
        ->and(statutDemande($demande))->toBe('ATTRIBUEE')
        ->and(Mission::query()->where('demande_id', $demande)->count())->toBe(1)
        ->and(Mission::query()->where('demande_id', $demande)->value('statut'))->toBe(StatutMission::Attribuee);
});

it('refuse une seconde acceptation avec un 409', function () {
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);
    $demande = choixDemande($client);
    $premiere = choixOffre($demande);
    $seconde = choixOffre($demande);

    $this->postJson("/api/v1/offres/{$premiere}/accepter")->assertOk();
    $this->postJson("/api/v1/offres/{$seconde}/accepter")->assertStatus(409);

    expect(statutOffre($premiere))->toBe('RETENUE')
        ->and(statutOffre($seconde))->toBe('REFUSEE');
});

it('refuse de réaccepter la même offre', function () {
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);
    $demande = choixDemande($client);
    $offre = choixOffre($demande);

    $this->postJson("/api/v1/offres/{$offre}/accepter")->assertOk();
    $this->postJson("/api/v1/offres/{$offre}/accepter")->assertStatus(409);
});

it('interdit à un autre client d\'accepter une offre', function () {
    $proprietaire = Utilisateur::factory()->create();
    $intrus = Utilisateur::factory()->create();
    Sanctum::actingAs($intrus);
    $demande = choixDemande($proprietaire);
    $offre = choixOffre($demande);

    $this->postJson("/api/v1/offres/{$offre}/accepter")->assertForbidden();

    expect(statutOffre($offre))->toBe('EN_ATTENTE')
        ->and(statutDemande($demande))->toBe('PUBLIEE');
});

it('interdit à un intervenant d\'accepter une offre', function () {
    $client = Utilisateur::factory()->create();
    $demande = choixDemande($client);
    $offre = choixOffre($demande);
    Sanctum::actingAs(Utilisateur::factory()->role(Role::Intervenant)->create());

    $this->postJson("/api/v1/offres/{$offre}/accepter")->assertForbidden();
});

it('refuse d\'accepter une offre sur une demande annulée', function () {
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);
    $demande = choixDemande($client, ['statut' => 'ANNULEE']);
    $offre = choixOffre($demande);

    $this->postJson("/api/v1/offres/{$offre}/accepter")->assertStatus(409);
});

it('refuse d\'accepter une offre retirée', function () {
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);
    $demande = choixDemande($client);
    $offre = choixOffre($demande, ['statut' => 'RETIREE']);

    $this->postJson("/api/v1/offres/{$offre}/accepter")->assertStatus(409);
});

it('répond 404 pour une offre inconnue', function () {
    Sanctum::actingAs(Utilisateur::factory()->create());

    $this->postJson('/api/v1/offres/999999/accepter')->assertNotFound();
});

it('refuse l\'acceptation sans jeton', function () {
    $client = Utilisateur::factory()->create();
    $offre = choixOffre(choixDemande($client));

    $this->postJson("/api/v1/offres/{$offre}/accepter")->assertUnauthorized();
});

it('liste les offres de sa demande au demandeur', function () {
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);
    $demande = choixDemande($client);
    choixOffre($demande);
    choixOffre($demande);
    choixOffre(choixDemande($client));

    $this->getJson("/api/v1/demandes/{$demande}/offres")
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('interdit de lister les offres de la demande d\'un autre', function () {
    $proprietaire = Utilisateur::factory()->create();
    Sanctum::actingAs(Utilisateur::factory()->create());
    $demande = choixDemande($proprietaire);
    choixOffre($demande);

    $this->getJson("/api/v1/demandes/{$demande}/offres")->assertForbidden();
});

it('interdit à un intervenant de lister les offres', function () {
    $client = Utilisateur::factory()->create();
    $demande = choixDemande($client);
    choixOffre($demande);
    Sanctum::actingAs(Utilisateur::factory()->role(Role::Intervenant)->create());

    $this->getJson("/api/v1/demandes/{$demande}/offres")->assertForbidden();
});
