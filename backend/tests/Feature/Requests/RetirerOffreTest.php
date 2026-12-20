<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\StatutOffre;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    DB::table('transitions_demandes_offres')->truncate();
});

afterEach(function () {
    DB::table('transitions_demandes_offres')->truncate();
});

function creerDemandePourRetirerOffrePourRetirerOffre(array $surcharge = []): int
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

function creerOffrePourRetirerOffre(int $demandeId, int $intervenantId, string $statut = 'EN_ATTENTE'): int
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

function intervenantValidePourRetirerOffrePourRetirerOffre(): Utilisateur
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

it('permet à l\'intervenant de retirer son offre EN_ATTENTE', function () {
    $intervenant = intervenantValidePourRetirerOffre();
    Sanctum::actingAs($intervenant);
    $demandeId = creerDemandePourRetirerOffre();
    $offreId = creerOffre($demandeId, $intervenant->id_utilisateur, 'EN_ATTENTE');

    $response = $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    $response->assertStatus(200);
    $offre = DB::table('offres')->where('id_offre', $offreId)->first();
    expect($offre->statut)->toBe('RETIREE');
    expect($offre->date_cloture)->not->toBeNull();
    expect($offre->motif_retrait)->toBe('Motif de retrait');

    $trace = DB::table('transitions_demandes_offres')
        ->where('offre_id', $offreId)
        ->first();

    expect($trace)->not->toBeNull();
    expect($trace->ancien_statut)->toBe('EN_ATTENTE');
    expect($trace->nouveau_statut)->toBe('RETIREE');
    expect($trace->acteur_type)->toBe('INTERVENANT');
    expect($trace->motif_code)->toBe('RETRAIT_INTERVENANT');
});

it('permet à l\'intervenant de retirer son offre RETENUE', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    $intervenant = intervenantValidePourRetirerOffre();
    Sanctum::actingAs($intervenant);
    $demandeId = creerDemandePourRetirerOffre(['demandeur_id' => $client->id_utilisateur, 'statut' => 'ATTRIBUEE']);
    $offreId = creerOffre($demandeId, $intervenant->id_utilisateur, 'RETENUE');

    $response = $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    $response->assertStatus(200);
    $offre = DB::table('offres')->where('id_offre', $offreId)->first();
    expect($offre->statut)->toBe('RETIREE');
});

it('refuse le retrait d\'une offre RETIREE', function () {
    $intervenant = intervenantValidePourRetirerOffre();
    Sanctum::actingAs($intervenant);
    $demandeId = creerDemandePourRetirerOffre();
    $offreId = creerOffre($demandeId, $intervenant->id_utilisateur, 'RETIREE');

    $response = $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    $response->assertStatus(409);
    $response->assertJson(['message' => 'Cette offre ne peut plus être retirée']);
});

it('refuse le retrait d\'une offre REFUSEE', function () {
    $intervenant = intervenantValidePourRetirerOffre();
    Sanctum::actingAs($intervenant);
    $demandeId = creerDemandePourRetirerOffre();
    $offreId = creerOffre($demandeId, $intervenant->id_utilisateur, 'REFUSEE');

    $response = $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    $response->assertStatus(409);
});

it('refuse le retrait d\'une offre d\'un autre intervenant', function () {
    $intervenant1 = intervenantValidePourRetirerOffre();
    $intervenant2 = intervenantValidePourRetirerOffre();
    Sanctum::actingAs($intervenant2);
    $demandeId = creerDemandePourRetirerOffre();
    $offreId = creerOffre($demandeId, $intervenant1->id_utilisateur, 'EN_ATTENTE');

    $response = $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    $response->assertStatus(403);
});

it('refuse le retrait sans authentification', function () {
    $demandeId = creerDemandePourRetirerOffre();
    $offreId = creerOffre($demandeId, Utilisateur::factory()->role(Role::Intervenant)->create()->id_utilisateur, 'EN_ATTENTE');

    $response = $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    $response->assertStatus(401);
});

it('refuse le retrait avec un mauvais rôle', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    Sanctum::actingAs($client);
    $demandeId = creerDemandePourRetirerOffre();
    $offreId = creerOffre($demandeId, $client->id_utilisateur, 'EN_ATTENTE');

    $response = $this->postJson("/api/v1/offres/{$offreId}/retirer", [
        'motif' => 'Motif de retrait',
    ]);

    $response->assertStatus(403);
});
