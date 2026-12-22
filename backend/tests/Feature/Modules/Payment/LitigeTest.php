<?php

namespace Tests\Feature\Modules\Payment;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Payment\Application\ResoudreLitige;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Infrastructure\Models\Litige;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('un responsable peut resoudre un litige', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $responsable = Utilisateur::factory()->create(['role' => Role::Responsable->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $paiement = Paiement::factory()->create([
        'mission_id' => $mission->id_mission,
        'client_id' => $client->id_utilisateur,
        'statut' => StatutPaiement::Litige,
        'montant_fcfa' => 5000,
        'cle_idempotence' => 'test-key-litige',
        'psp_transaction_id' => 'psp_tx_litige',
    ]);

    $litige = Litige::factory()->create([
        'paiement_id' => $paiement->id_paiement,
        'statut' => 'OUVERT',
    ]);

    $resoudreLitige = app(ResoudreLitige::class);

    $result = $resoudreLitige->executer(
        $litige->id_litige,
        'VERSER',
        $responsable->id_utilisateur,
        'Versement confirmé par intervenant',
    );

    $this->assertDatabaseHas('litiges', [
        'id_litige' => $litige->id_litige,
        'statut' => 'RESOLU',
        'decide_par' => $responsable->id_utilisateur,
    ]);

    $this->assertEquals(StatutPaiement::Cloture, $result->statut);
});

test('un non responsable ne peut pas resoudre un litige', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $paiement = Paiement::factory()->create([
        'mission_id' => $mission->id_mission,
        'client_id' => $client->id_utilisateur,
        'statut' => StatutPaiement::Litige,
        'montant_fcfa' => 5000,
        'cle_idempotence' => 'test-key-no-resp',
        'psp_transaction_id' => 'psp_tx_no_resp',
    ]);

    $litige = Litige::factory()->create([
        'paiement_id' => $paiement->id_paiement,
        'statut' => 'OUVERT',
    ]);

    $resoudreLitige = app(ResoudreLitige::class);

    $this->expectException(\RuntimeException::class);
    $this->expectExceptionMessage('Seul un RESPONSABLE peut résoudre un litige');

    $resoudreLitige->executer(
        $litige->id_litige,
        'VERSER',
        $client->id_utilisateur,
        'Tentative non autorisée',
    );
});

test('un litige ne peut pas etre ouvert trop tot', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $paiement = Paiement::factory()->create([
        'mission_id' => $mission->id_mission,
        'client_id' => $client->id_utilisateur,
        'statut' => StatutPaiement::Initie, // Initie ne peut pas ouvrir un litige
        'montant_fcfa' => 5000,
        'cle_idempotence' => 'test-key-tot',
        'psp_transaction_id' => 'psp_tx_tot',
    ]);

    // INITIE ne peut pas ouvrir un litige
    $response = $this->actingAs($client)
        ->postJson('/api/v1/paiements/'.$paiement->id_paiement.'/litiges', [
            'motif' => 'Contestation immédiate',
        ]);

    $response->assertStatus(409);
});

test('un seul litige ouvert par paiement', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $paiement = Paiement::factory()->create([
        'mission_id' => $mission->id_mission,
        'client_id' => $client->id_utilisateur,
        'statut' => StatutPaiement::Sequestre,
        'montant_fcfa' => 5000,
        'cle_idempotence' => 'test-key-unique',
        'psp_transaction_id' => 'psp_tx_unique',
    ]);

    // Premier litige
    $this->actingAs($client)
        ->postJson('/api/v1/paiements/'.$paiement->id_paiement.'/litiges', [
            'motif' => 'Premier litige',
        ])
        ->assertStatus(201);

    // Deuxième litige devrait échouer
    $response = $this->actingAs($client)
        ->postJson('/api/v1/paiements/'.$paiement->id_paiement.'/litiges', [
            'motif' => 'Deuxième litige',
        ]);

    $response->assertStatus(400);
});
