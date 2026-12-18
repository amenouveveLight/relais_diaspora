<?php

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutMission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;

function missionWorkflowFixture(): array
{
    $client = Utilisateur::factory()->role(Role::Client)->create();
    $intervenant = Utilisateur::factory()->role(Role::Intervenant)->create();
    $demandeId = DB::table('demandes')->insertGetId([
        'demandeur_id' => $client->id_utilisateur,
        'type' => 'SERVICE',
        'titre' => 'Mission de test',
        'description' => 'Description',
        'lieu' => 'Lomé',
        'statut' => 'ATTRIBUEE',
    ], 'id_demande');
    $offreId = DB::table('offres')->insertGetId([
        'demande_id' => $demandeId,
        'intervenant_id' => $intervenant->id_utilisateur,
        'proposition' => 'Proposition',
        'montant' => 1000,
        'delai_jours' => 1,
        'statut' => 'RETENUE',
    ], 'id_offre');
    $missionId = DB::table('missions')->insertGetId([
        'demande_id' => $demandeId,
        'offre_id' => $offreId,
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'statut' => StatutMission::Attribuee->value,
    ], 'id_mission');

    return compact('client', 'intervenant', 'demandeId', 'missionId');
}

it('exécute le parcours mission complet et confirme avec un code à usage unique', function () {
    $fixture = missionWorkflowFixture();
    $missionUrl = "/api/v1/missions/{$fixture['missionId']}";

    Sanctum::actingAs($fixture['intervenant']);
    $this->postJson($missionUrl.'/demarrer')
        ->assertOk()
        ->assertJsonPath('data.statut', 'EN_COURS');
    $this->postJson($missionUrl.'/etapes', ['description' => 'La préparation est terminée.'])
        ->assertOk()
        ->assertJsonPath('data.statut', 'PREUVE_DEPOSEE');
    $this->postJson($missionUrl.'/en-route')
        ->assertOk()
        ->assertJsonPath('data.statut', 'EN_ROUTE');

    Sanctum::actingAs($fixture['client']);
    $code = $this->getJson($missionUrl.'/code-remise')
        ->assertOk()
        ->json('code');
    expect($code)->toMatch('/^\d{6}$/');

    $code = $this->postJson($missionUrl.'/code-remise/regenerer')
        ->assertOk()
        ->json('code');
    expect($code)->toMatch('/^\d{6}$/');

    $this->getJson($missionUrl.'/code-remise')
        ->assertOk()
        ->assertJsonPath('code', null);

    Sanctum::actingAs($fixture['intervenant']);
    $this->postJson($missionUrl.'/livrer')
        ->assertOk()
        ->assertJsonPath('data.statut', 'LIVREE');

    Sanctum::actingAs($fixture['client']);
    $this->postJson($missionUrl.'/confirmer', ['code' => $code])
        ->assertOk()
        ->assertJsonPath('data.statut', 'CONFIRMEE')
        ->assertJsonMissingPath('data.code_remise_hash');

    expect(DB::table('missions')->where('id_mission', $fixture['missionId'])->value('code_remise_consomme_le'))
        ->not->toBeNull()
        ->and(DB::table('etapes_mission')->where('mission_id', $fixture['missionId'])->count())->toBe(5);
});

it('refuse un code de remise incorrect sans changer le statut', function () {
    $fixture = missionWorkflowFixture();
    DB::table('missions')->where('id_mission', $fixture['missionId'])->update([
        'statut' => StatutMission::Livree->value,
        'code_remise_hash' => Hash::make('123456'),
    ]);

    Sanctum::actingAs($fixture['client']);
    $this->postJson("/api/v1/missions/{$fixture['missionId']}/confirmer", ['code' => '654321'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    expect(DB::table('missions')->where('id_mission', $fixture['missionId'])->value('statut'))
        ->toBe(StatutMission::Livree->value);
});

it('permet au participant d’annuler une mission non terminée et refuse un tiers', function () {
    $fixture = missionWorkflowFixture();
    $tiers = Utilisateur::factory()->role(Role::Client)->create();

    Sanctum::actingAs($tiers);
    $this->postJson("/api/v1/missions/{$fixture['missionId']}/annuler")
        ->assertForbidden();

    Sanctum::actingAs($fixture['client']);
    $this->postJson("/api/v1/missions/{$fixture['missionId']}/annuler", ['raison' => 'Demande annulée.'])
        ->assertOk()
        ->assertJsonPath('data.statut', 'ANNULEE');
});
