<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

function offreIntervenant(string $statutValidation = 'VALIDE', array $surcharge = []): Utilisateur
{
    $utilisateur = Utilisateur::factory()->role(Role::Intervenant)->create($surcharge);

    $profil = [
        'utilisateur_id' => $utilisateur->id_utilisateur,
        'type_intervenant' => 'LIVREUR',
        'statut_validation' => $statutValidation,
    ];

    if ($statutValidation !== 'EN_ATTENTE') {
        $profil['valide_par'] = Utilisateur::factory()->role(Role::Responsable)->create()->id_utilisateur;
        $profil['valide_le'] = now();
    }

    DB::table('profils_intervenant')->insert($profil);

    return $utilisateur;
}

function offreDemande(array $surcharge = []): int
{
    return DB::table('demandes')->insertGetId(array_merge([
        'demandeur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => 'Demande',
        'description' => 'Description',
        'lieu' => 'Lomé',
    ], $surcharge), 'id_demande');
}

function offreDonnees(array $surcharge = []): array
{
    return array_merge([
        'proposition' => 'Je peux le faire demain matin.',
        'montant' => 8000,
        'delai_jours' => 2,
    ], $surcharge);
}

function urlOffres(int $demandeId): string
{
    return "/api/v1/demandes/{$demandeId}/offres";
}

it('dépose une offre en attente au nom de l\'intervenant connecté', function () {
    $intervenant = offreIntervenant();
    Sanctum::actingAs($intervenant);
    $demande = offreDemande();

    $reponse = $this->postJson(urlOffres($demande), offreDonnees())
        ->assertCreated()
        ->assertJsonPath('data.statut', 'EN_ATTENTE');

    $ligne = DB::table('offres')->where('id_offre', $reponse->json('data.id_offre'))->first();
    expect($ligne->intervenant_id)->toBe($intervenant->id_utilisateur)
        ->and($ligne->demande_id)->toBe($demande);
});

it('accepte une offre égale au budget maximum', function () {
    Sanctum::actingAs(offreIntervenant());
    $demande = offreDemande(['type' => 'COURSE', 'budget_max' => 10000]);

    $this->postJson(urlOffres($demande), offreDonnees(['montant' => 10000]))->assertCreated();
});

it('refuse une offre au-dessus du budget maximum', function () {
    Sanctum::actingAs(offreIntervenant());
    $demande = offreDemande(['type' => 'COURSE', 'budget_max' => 10000]);

    $this->postJson(urlOffres($demande), offreDonnees(['montant' => 10001]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('montant');

    expect(DB::table('offres')->count())->toBe(0);
});

it('accepte tout montant quand la demande n\'a pas de budget maximum', function () {
    Sanctum::actingAs(offreIntervenant());
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees(['montant' => 5000000]))->assertCreated();
});

it('refuse un intervenant dont le profil est :dataset', function (string $statut) {
    Sanctum::actingAs(offreIntervenant($statut));
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees())->assertForbidden();

    expect(DB::table('offres')->count())->toBe(0);
})->with(['EN_ATTENTE', 'REFUSE']);

it('refuse un intervenant validé dont le compte est restreint', function () {
    Sanctum::actingAs(offreIntervenant('VALIDE', ['statut' => StatutUtilisateur::Restreint]));
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees())->assertForbidden();
});

it('refuse une offre sur une demande :dataset', function (string $statut) {
    Sanctum::actingAs(offreIntervenant());
    $demande = offreDemande(['statut' => $statut]);

    $this->postJson(urlOffres($demande), offreDonnees())->assertStatus(409);
})->with(['ATTRIBUEE', 'ANNULEE']);

it('refuse une seconde offre du même intervenant', function () {
    Sanctum::actingAs(offreIntervenant());
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees())->assertCreated();
    $this->postJson(urlOffres($demande), offreDonnees(['montant' => 7000]))->assertStatus(409);

    expect(DB::table('offres')->count())->toBe(1);
});

it('refuse l\'offre d\'un intervenant sur sa propre demande', function () {
    $intervenant = offreIntervenant();
    Sanctum::actingAs($intervenant);
    $demande = offreDemande(['demandeur_id' => $intervenant->id_utilisateur]);

    $this->postJson(urlOffres($demande), offreDonnees())->assertForbidden();
});

it('interdit à un client de déposer une offre', function () {
    Sanctum::actingAs(Utilisateur::factory()->create());
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees())->assertForbidden();
});

it('refuse une offre sans jeton', function () {
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees())->assertUnauthorized();
});

it('répond 404 pour une demande inconnue', function () {
    Sanctum::actingAs(offreIntervenant());

    $this->postJson(urlOffres(999999), offreDonnees())->assertNotFound();
});

it('ignore l\'intervenant et le statut envoyés dans le corps', function () {
    $intervenant = offreIntervenant();
    Sanctum::actingAs($intervenant);
    $autre = Utilisateur::factory()->create();
    $demande = offreDemande();

    $reponse = $this->postJson(urlOffres($demande), offreDonnees([
        'intervenant_id' => $autre->id_utilisateur,
        'statut' => 'RETENUE',
    ]))->assertCreated();

    $ligne = DB::table('offres')->where('id_offre', $reponse->json('data.id_offre'))->first();
    expect($ligne->intervenant_id)->toBe($intervenant->id_utilisateur)
        ->and($ligne->statut)->toBe('EN_ATTENTE');
});

it('refuse une offre dont la proposition contient des coordonnées et journalise le blocage', function () {
    $intervenant = offreIntervenant();
    Sanctum::actingAs($intervenant);
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees([
        'proposition' => 'Appelez-moi au 90 12 34 56 pour organiser la livraison.',
    ]))->assertForbidden();

    expect(DB::table('offres')->count())->toBe(0);
    $this->assertDatabaseHas('detections', [
        'utilisateur_id' => $intervenant->id_utilisateur,
        'type_contenu' => 'OFFRE_PROPOSITION',
        'contenu_id' => $demande,
    ]);
});

it('refuse une offre mal formée : :dataset', function (array $corps) {
    Sanctum::actingAs(offreIntervenant());
    $demande = offreDemande();

    $this->postJson(urlOffres($demande), offreDonnees($corps))->assertStatus(422);
})->with([
    'montant nul' => [['montant' => 0]],
    'délai nul' => [['delai_jours' => 0]],
    'proposition vide' => [['proposition' => '']],
]);
