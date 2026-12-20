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

function creerDemandePourAnnulerPourAnnuler(array $surcharge = []): int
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

function creerOffrePourAnnuler(int $demandeId, int $intervenantId, string $statut = 'EN_ATTENTE'): int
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

it('permet au client d\'annuler sa demande PUBLIEE', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    Sanctum::actingAs($client);
    $demandeId = creerDemandePourAnnuler(['demandeur_id' => $client->id_utilisateur]);

    // Vérifier le statut avant l'appel
    $demandeAvant = DB::table('demandes')->where('id_demande', $demandeId)->first();
    dump('Statut avant annulation:', $demandeAvant->statut);

    $response = $this->postJson("/api/v1/demandes/{$demandeId}/annuler", [
        'motif' => 'Motif d\'annulation',
    ]);

    if ($response->status() !== 200) {
        dump($response->json());
    }

    $response->assertStatus(200);
    $demande = DB::table('demandes')->where('id_demande', $demandeId)->first();
    expect($demande->statut)->toBe('ANNULEE');
    expect($demande->date_cloture)->not->toBeNull();
    expect($demande->motif_annulation)->toBe('Motif d\'annulation');

    $trace = DB::table('transitions_demandes_offres')
        ->where('demande_id', $demandeId)
        ->first();

    expect($trace)->not->toBeNull();
    expect($trace->ancien_statut)->toBe('PUBLIEE');
    expect($trace->nouveau_statut)->toBe('ANNULEE');
    expect($trace->acteur_type)->toBe('CLIENT');
    expect($trace->motif_code)->toBe('ANNULATION_CLIENT');
});

it('permet au client d\'annuler sa demande ATTRIBUEE', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    $intervenant = Utilisateur::factory()->role(Role::Intervenant)->create();
    DB::table('profils_intervenant')->insert([
        'utilisateur_id' => $intervenant->id_utilisateur,
        'type_intervenant' => 'LIVREUR',
        'statut_validation' => 'VALIDE',
        'valide_par' => Utilisateur::factory()->role(Role::Responsable)->create()->id_utilisateur,
        'valide_le' => now(),
    ]);
    Sanctum::actingAs($client);
    $demandeId = creerDemandePourAnnuler(['demandeur_id' => $client->id_utilisateur, 'statut' => 'ATTRIBUEE']);
    creerOffre($demandeId, $intervenant->id_utilisateur, 'RETENUE');

    $response = $this->postJson("/api/v1/demandes/{$demandeId}/annuler", [
        'motif' => 'Motif d\'annulation',
    ]);

    $response->assertStatus(200);
    $demande = DB::table('demandes')->where('id_demande', $demandeId)->first();
    expect($demande->statut)->toBe('ANNULEE');
});

it('refuse l\'annulation d\'une demande ANNULEE', function () {
    $client = Utilisateur::factory()->role(Role::Client)->create();
    Sanctum::actingAs($client);
    $demandeId = creerDemandePourAnnuler(['demandeur_id' => $client->id_utilisateur, 'statut' => 'ANNULEE']);

    $response = $this->postJson("/api/v1/demandes/{$demandeId}/annuler", [
        'motif' => 'Motif d\'annulation',
    ]);

    $response->assertStatus(409);
    $response->assertJson(['message' => 'Cette demande ne peut plus être annulée']);
});

it('refuse l\'annulation d\'une demande d\'un autre client', function () {
    $client1 = Utilisateur::factory()->role(Role::Client)->create();
    $client2 = Utilisateur::factory()->role(Role::Client)->create();
    Sanctum::actingAs($client2);
    $demandeId = creerDemandePourAnnuler(['demandeur_id' => $client1->id_utilisateur]);

    $response = $this->postJson("/api/v1/demandes/{$demandeId}/annuler", [
        'motif' => 'Motif d\'annulation',
    ]);

    $response->assertStatus(403);
});

it('refuse l\'annulation sans authentification', function () {
    $demandeId = creerDemandePourAnnuler();

    $response = $this->postJson("/api/v1/demandes/{$demandeId}/annuler", [
        'motif' => 'Motif d\'annulation',
    ]);

    $response->assertStatus(401);
});

it('refuse l\'annulation avec un mauvais rôle', function () {
    $intervenant = Utilisateur::factory()->role(Role::Intervenant)->create();
    Sanctum::actingAs($intervenant);
    $demandeId = creerDemandePourAnnuler(['demandeur_id' => $intervenant->id_utilisateur]);

    $response = $this->postJson("/api/v1/demandes/{$demandeId}/annuler", [
        'motif' => 'Motif d\'annulation',
    ]);

    $response->assertStatus(403);
});
