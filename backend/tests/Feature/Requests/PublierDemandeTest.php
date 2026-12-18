<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

const URL_DEMANDES = '/api/v1/demandes';

function donneesDemande(array $surcharge = []): array
{
    return array_merge([
        'type' => 'SERVICE',
        'titre' => 'Réparer le portail',
        'description' => 'Le portail de la maison familiale est bloqué.',
        'lieu' => 'Lomé',
    ], $surcharge);
}

function donneesCourse(array $surcharge = []): array
{
    return donneesDemande(array_merge([
        'type' => 'COURSE',
        'titre' => 'Courses au marché',
        'budget_max' => 25000,
        'lignes' => [
            ['libelle' => 'Riz 25 kg', 'quantite' => 1, 'prix_max' => 18000],
            ['libelle' => 'Huile 5 L', 'quantite' => 2],
        ],
    ], $surcharge));
}

function clientConnecte(): Utilisateur
{
    $client = Utilisateur::factory()->create();
    Sanctum::actingAs($client);

    return $client;
}

function insererDemande(array $surcharge = []): int
{
    return DB::table('demandes')->insertGetId(array_merge([
        'demandeur_id' => Utilisateur::factory()->create()->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => 'Demande',
        'description' => 'Description',
        'lieu' => 'Lomé',
        'adresse_precise' => 'Rue 12, porte bleue',
    ], $surcharge), 'id_demande');
}

it('publie un service avec le statut PUBLIEE', function () {
    $client = clientConnecte();

    $reponse = $this->postJson(URL_DEMANDES, donneesDemande())
        ->assertCreated()
        ->assertJsonPath('data.statut', 'PUBLIEE');

    $ligne = DB::table('demandes')->where('id_demande', $reponse->json('data.id_demande'))->first();
    expect($ligne->demandeur_id)->toBe($client->id_utilisateur);
});

it('publie une demande de type :dataset', function (string $type) {
    clientConnecte();

    $this->postJson(URL_DEMANDES, donneesDemande(['type' => $type]))
        ->assertCreated()
        ->assertJsonPath('data.type', $type);
})->with(['SERVICE', 'MAISON', 'CONSTRUCTION']);

it('publie une course avec ses lignes', function () {
    clientConnecte();

    $reponse = $this->postJson(URL_DEMANDES, donneesCourse())
        ->assertCreated()
        ->assertJsonCount(2, 'data.lignes');

    $id = $reponse->json('data.id_demande');
    expect(DB::table('lignes_course')->where('demande_id', $id)->count())->toBe(2);
});

it('refuse une course sans budget plafond', function () {
    clientConnecte();

    $this->postJson(URL_DEMANDES, donneesCourse(['budget_max' => null]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('budget_max');
});

it('refuse une course sans lignes', function () {
    clientConnecte();

    $this->postJson(URL_DEMANDES, donneesCourse(['lignes' => []]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('lignes');
});

it('refuse des lignes sur une demande qui n\'est pas une course', function () {
    clientConnecte();

    $this->postJson(URL_DEMANDES, donneesDemande(['lignes' => [['libelle' => 'Riz', 'quantite' => 1]]]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('lignes');
});

it('refuse un budget nul', function () {
    clientConnecte();

    $this->postJson(URL_DEMANDES, donneesDemande(['budget_max' => 0]))
        ->assertStatus(422)
        ->assertJsonValidationErrors('budget_max');
});

it('interdit la publication à un intervenant', function () {
    Sanctum::actingAs(Utilisateur::factory()->role(Role::Intervenant)->create());

    $this->postJson(URL_DEMANDES, donneesDemande())->assertForbidden();
});

it('refuse la publication sans jeton', function () {
    $this->postJson(URL_DEMANDES, donneesDemande())->assertUnauthorized();
});

it('modère les champs publics de la demande et les détails textuels', function (array $surcharge) {
    clientConnecte();

    $this->postJson(URL_DEMANDES, donneesDemande($surcharge))
        ->assertForbidden();
})->with([
    [['titre' => 'Appelez-moi au 90 12 34 56']],
    [['lieu' => 'Contactez-moi sur WhatsApp']],
    [['details' => ['instructions' => 'Mon numéro 90123456']]],
    [['type' => 'COURSE', 'budget_max' => 25000, 'lignes' => [['libelle' => 'Écrivez-moi kofi@example.com', 'quantite' => 1]]]],
]);

it('laisse passer les prix, quantités, dates et références de commande', function () {
    clientConnecte();

    $this->postJson(URL_DEMANDES, donneesDemande([
        'titre' => 'Acheter 25 kg de riz à 12000 FCFA',
        'description' => 'Livraison le 2026-04-15 pour la commande CMD-123.',
    ]))->assertCreated();
});

it('ignore le demandeur et le statut envoyés dans le corps', function () {
    $client = clientConnecte();
    $autre = Utilisateur::factory()->create();

    $reponse = $this->postJson(URL_DEMANDES, donneesDemande([
        'demandeur_id' => $autre->id_utilisateur,
        'statut' => 'ATTRIBUEE',
    ]))->assertCreated();

    $ligne = DB::table('demandes')->where('id_demande', $reponse->json('data.id_demande'))->first();
    expect($ligne->demandeur_id)->toBe($client->id_utilisateur)
        ->and($ligne->statut)->toBe('PUBLIEE');
});

it('liste les demandes publiées sans jamais montrer l\'adresse précise', function () {
    Sanctum::actingAs(Utilisateur::factory()->role(Role::Intervenant)->create());
    insererDemande();
    insererDemande(['statut' => 'ANNULEE']);

    $reponse = $this->getJson(URL_DEMANDES)
        ->assertOk()
        ->assertJsonCount(1, 'data');

    expect($reponse->getContent())->not->toContain('Rue 12');
});

it('filtre la liste par type', function () {
    Sanctum::actingAs(Utilisateur::factory()->role(Role::Intervenant)->create());
    insererDemande(['type' => 'SERVICE']);
    insererDemande(['type' => 'MAISON']);

    $this->getJson(URL_DEMANDES.'?type=MAISON')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.type', 'MAISON');
});

it('refuse la liste sans jeton', function () {
    $this->getJson(URL_DEMANDES)->assertUnauthorized();
});
