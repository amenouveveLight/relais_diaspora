<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

const ADRESSE_SECRETE = 'Rue 12, porte bleue';

function adrDemande(Utilisateur $client, array $surcharge = []): int
{
    return DB::table('demandes')->insertGetId(array_merge([
        'demandeur_id' => $client->id_utilisateur,
        'type' => 'MAISON',
        'titre' => 'Entretien de la maison',
        'description' => 'Description',
        'lieu' => 'Lomé',
        'adresse_precise' => ADRESSE_SECRETE,
    ], $surcharge), 'id_demande');
}

function adrOffre(int $demandeId, Utilisateur $intervenant, string $statut): void
{
    DB::table('offres')->insert([
        'demande_id' => $demandeId,
        'intervenant_id' => $intervenant->id_utilisateur,
        'proposition' => 'Je m\'en occupe',
        'montant' => 5000,
        'delai_jours' => 2,
        'statut' => $statut,
    ]);
}

function adrIntervenant(): Utilisateur
{
    return Utilisateur::factory()->role(Role::Intervenant)->create();
}

it('montre l\'adresse précise au demandeur', function () {
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);
    $demande = adrDemande($client);

    $this->getJson("/api/v1/demandes/{$demande}")
        ->assertOk()
        ->assertJsonPath('data.adresse_precise', ADRESSE_SECRETE);
});

it('montre l\'adresse précise à l\'intervenant retenu', function () {
    $client = Utilisateur::factory()->create();
    $intervenant = adrIntervenant();
    $demande = adrDemande($client);
    adrOffre($demande, $intervenant, 'RETENUE');
    Sanctum::actingAs($intervenant);

    $this->getJson("/api/v1/demandes/{$demande}")
        ->assertOk()
        ->assertJsonPath('data.adresse_precise', ADRESSE_SECRETE);
});

it('cache l\'adresse précise à un intervenant sans offre', function () {
    $demande = adrDemande(Utilisateur::factory()->create());
    Sanctum::actingAs(adrIntervenant());

    $reponse = $this->getJson("/api/v1/demandes/{$demande}")->assertOk();

    expect($reponse->getContent())->not->toContain('Rue 12');
});

it('cache l\'adresse précise à un intervenant dont l\'offre est :dataset', function (string $statut) {
    $intervenant = adrIntervenant();
    $demande = adrDemande(Utilisateur::factory()->create());
    adrOffre($demande, $intervenant, $statut);
    Sanctum::actingAs($intervenant);

    $reponse = $this->getJson("/api/v1/demandes/{$demande}")->assertOk();

    expect($reponse->getContent())->not->toContain('Rue 12');
})->with(['EN_ATTENTE', 'REFUSEE', 'RETIREE']);

it('cache l\'adresse précise à un autre client', function () {
    $demande = adrDemande(Utilisateur::factory()->create());
    Sanctum::actingAs(Utilisateur::factory()->create());

    $reponse = $this->getJson("/api/v1/demandes/{$demande}")->assertOk();

    expect($reponse->getContent())->not->toContain('Rue 12');
});

it('cache l\'adresse précise à l\'intervenant retenu d\'une autre demande', function () {
    $intervenant = adrIntervenant();
    $client = Utilisateur::factory()->create();
    $autreDemande = adrDemande($client);
    $demande = adrDemande($client);
    adrOffre($autreDemande, $intervenant, 'RETENUE');
    Sanctum::actingAs($intervenant);

    $reponse = $this->getJson("/api/v1/demandes/{$demande}")->assertOk();

    expect($reponse->getContent())->not->toContain('Rue 12');
});

it('révèle l\'adresse au seul intervenant retenu après l\'acceptation', function () {
    $client = Utilisateur::factory()->create();
    $retenu = adrIntervenant();
    $ecarte = adrIntervenant();
    $demande = adrDemande($client);
    adrOffre($demande, $retenu, 'EN_ATTENTE');
    adrOffre($demande, $ecarte, 'EN_ATTENTE');
    $offreRetenue = DB::table('offres')->where('intervenant_id', $retenu->id_utilisateur)->value('id_offre');

    Sanctum::actingAs($client);
    $this->postJson("/api/v1/offres/{$offreRetenue}/accepter")->assertOk();

    Sanctum::actingAs($ecarte);
    $reponse = $this->getJson("/api/v1/demandes/{$demande}")->assertOk();
    expect($reponse->getContent())->not->toContain('Rue 12');

    Sanctum::actingAs($retenu);
    $this->getJson("/api/v1/demandes/{$demande}")
        ->assertOk()
        ->assertJsonPath('data.adresse_precise', ADRESSE_SECRETE);
});

it('ne montre jamais l\'adresse précise dans la liste', function () {
    $client = Utilisateur::factory()->create();
    $intervenant = adrIntervenant();
    $demande = adrDemande($client);
    adrOffre($demande, $intervenant, 'RETENUE');

    foreach ([$client, $intervenant] as $utilisateur) {
        Sanctum::actingAs($utilisateur);
        $reponse = $this->getJson('/api/v1/demandes')->assertOk();

        expect($reponse->getContent())->not->toContain('Rue 12');
    }
});

it('refuse le détail sans jeton', function () {
    $demande = adrDemande(Utilisateur::factory()->create());

    $this->getJson("/api/v1/demandes/{$demande}")->assertUnauthorized();
});

it('répond 404 pour une demande inconnue', function () {
    Sanctum::actingAs(Utilisateur::factory()->create());

    $this->getJson('/api/v1/demandes/999999')->assertNotFound();
});
