<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

function creerDemandePourAdressePrecisePourAdressePrecise(array $surcharge = []): int
{
    return DB::table('demandes')->insertGetId(array_merge([
        'demandeur_id' => Utilisateur::factory()->role(Role::Client)->create()->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => 'Demande',
        'description' => 'Description',
        'lieu' => 'Lomé',
        'statut' => 'PUBLIEE',
    ], $surcharge), 'id_demande');
}

function creerOffrePourAdressePrecisePourAdressePrecise(int $demandeId, int $intervenantId, string $statut = 'EN_ATTENTE'): int
{
    return DB::table('offres')->insertGetId([
        'demande_id' => $demandeId,
        'intervenant_id' => $intervenantId,
        'proposition' => 'Je peux le faire',
        'montant' => 5000,
        'delai_jours' => 2,
        'statut' => $statut,
    ], 'id_offre');
}

function intervenantValidePourAdressePrecisePourAdressePrecise(): Utilisateur
{
    $intervenant = Utilisateur::factory()->role(Role::Intervenant)->create();
    DB::table('profils_intervenant')->insert([
        'utilisateur_id' => $intervenant->id_utilisateur,
        'type_intervenant' => 'LIVREUR',
        'statut_validation' => 'VALIDE',
        'valide_par' => Utilisateur::factory()->role(Role::Responsable)->create()->id_utilisateur,
        'valide_le' => now(),
    ]);

    return $intervenant;
}

it('l\'intervenant retenu perd l\'accès à l\'adresse précise après retrait de son offre', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    $intervenant = intervenantValidePourAdressePrecisePourAdressePrecise();
    $demandeId = creerDemandePourAdressePrecisePourAdressePrecise([
        'demandeur_id' => $client->id_utilisateur,
        'statut' => 'ATTRIBUEE',
        'adresse_precise' => 'Adresse secrète',
    ]);
    $offreId = creerOffrePourAdressePrecisePourAdressePrecise($demandeId, $intervenant->id_utilisateur, 'RETENUE');

    // Avant retrait : l'intervenant voit l'adresse
    Sanctum::actingAs($intervenant);
    $response = $this->getJson("/api/v1/demandes/{$demandeId}");

    $response->assertStatus(200);
    $data = $response->json('data');
    expect($data['adresse_precise'])->toBe('Adresse secrète');

    // Retrait de l'offre
    $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    // Après retrait : l'intervenant ne voit plus l'adresse
    $response = $this->getJson("/api/v1/demandes/{$demandeId}");

    $response->assertStatus(200);
    $data = $response->json('data');
    expect($data)->not->toHaveKey('adresse_precise');
});

it('le client conserve l\'accès à l\'adresse précise après annulation de sa demande', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    Sanctum::actingAs($client);
    $demandeId = creerDemandePourAdressePrecisePourAdressePrecise([
        'demandeur_id' => $client->id_utilisateur,
        'statut' => 'PUBLIEE',
        'adresse_precise' => 'Adresse secrète',
    ]);

    // Avant annulation : le client voit l'adresse
    $response = $this->getJson("/api/v1/demandes/{$demandeId}");

    $response->assertStatus(200);
    $data = $response->json('data');
    expect($data['adresse_precise'])->toBe('Adresse secrète');

    // Annulation de la demande
    $this->postJson("/api/v1/demandes/{$demandeId}/annuler", [
        'motif' => 'Motif d\'annulation',
    ]);

    // Après annulation : le client voit toujours l'adresse
    $response = $this->getJson("/api/v1/demandes/{$demandeId}");

    $response->assertStatus(200);
    $data = $response->json('data');
    expect($data['adresse_precise'])->toBe('Adresse secrète');
});

it('un intervenant non retenu ne voit jamais l\'adresse précise', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    $intervenant1 = intervenantValidePourAdressePrecisePourAdressePrecise();
    $intervenant2 = intervenantValidePourAdressePrecisePourAdressePrecise();
    $demandeId = creerDemandePourAdressePrecisePourAdressePrecise([
        'demandeur_id' => $client->id_utilisateur,
        'statut' => 'ATTRIBUEE',
        'adresse_precise' => 'Adresse secrète',
    ]);
    creerOffrePourAdressePrecisePourAdressePrecise($demandeId, $intervenant1->id_utilisateur, 'RETENUE');
    creerOffrePourAdressePrecisePourAdressePrecise($demandeId, $intervenant2->id_utilisateur, 'REFUSEE');

    Sanctum::actingAs($intervenant2);
    $response = $this->getJson("/api/v1/demandes/{$demandeId}");

    $response->assertStatus(200);
    $data = $response->json('data');
    expect($data)->not->toHaveKey('adresse_precise');
});
