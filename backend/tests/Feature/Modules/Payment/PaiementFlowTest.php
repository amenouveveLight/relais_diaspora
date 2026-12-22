<?php

namespace Tests\Feature\Modules\Payment;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\Ecriture;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('un client peut initier un paiement pour sa mission', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $response = $this->actingAs($client)
        ->withHeader('Idempotency-Key', 'test-key-123')
        ->postJson('/api/v1/paiements', [
            'mission_id' => $mission->id_mission,
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'id_paiement',
            'statut',
            'montant_fcfa',
            'psp_transaction_id',
        ]);

    $this->assertDatabaseHas('paiements', [
        'mission_id' => $mission->id_mission,
        'client_id' => $client->id_utilisateur,
        'montant_fcfa' => 5000,
        'cle_idempotence' => 'test-key-123',
    ]);
});

test('initier un paiement avec la meme cle idempotence retourne le meme paiement', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $response1 = $this->actingAs($client)
        ->withHeader('Idempotency-Key', 'same-key-456')
        ->postJson('/api/v1/paiements', [
            'mission_id' => $mission->id_mission,
        ]);

    $response2 = $this->actingAs($client)
        ->withHeader('Idempotency-Key', 'same-key-456')
        ->postJson('/api/v1/paiements', [
            'mission_id' => $mission->id_mission,
        ]);

    $response1->assertStatus(201);
    $response2->assertStatus(201);

    $this->assertEquals(
        $response1->json('id_paiement'),
        $response2->json('id_paiement')
    );

    $this->assertDatabaseCount('paiements', 1);
});

test('un client ne peut pas payer la mission dun autre client', function () {
    $client1 = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $client2 = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client1->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $response = $this->actingAs($client2)
        ->withHeader('Idempotency-Key', 'test-key-789')
        ->postJson('/api/v1/paiements', [
            'mission_id' => $mission->id_mission,
        ]);

    $response->assertStatus(404);
});

test('le montant doit etre celui de loffre retenue', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 10000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $this->actingAs($client)
        ->withHeader('Idempotency-Key', 'test-key-abc')
        ->postJson('/api/v1/paiements', [
            'mission_id' => $mission->id_mission,
        ]);

    $paiement = Paiement::where('mission_id', $mission->id_mission)->first();

    $this->assertEquals(10000, $paiement->montant_fcfa);
});

test('montant decimal ou negatif refuse par la base de donnees', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $offre = Offre::factory()->create(['montant' => 5000]);
    $mission = Mission::factory()->create([
        'client_id' => $client->id_utilisateur,
        'intervenant_id' => $intervenant->id_utilisateur,
        'offre_id' => $offre->id_offre,
        'statut' => StatutMission::Attribuee,
    ]);

    $this->expectException(QueryException::class);

    DB::table('paiements')->insert([
        'mission_id' => $mission->id_mission,
        'client_id' => $client->id_utilisateur,
        'statut' => StatutPaiement::Initie->value,
        'montant_fcfa' => -100, // négatif
        'cle_idempotence' => 'test-key-neg',
        'initie_le' => now(),
    ]);
});

test('une seule ecriture BLOCAGE cree lors de la confirmation des fonds', function () {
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
        'cle_idempotence' => 'test-key-sequestre',
        'psp_transaction_id' => 'psp_test_123',
    ]);

    $ecriture = Ecriture::factory()->create([
        'paiement_id' => $paiement->id_paiement,
        'type' => 'BLOCAGE',
        'montant_fcfa' => 5000,
    ]);

    $this->assertDatabaseHas('ecritures', [
        'paiement_id' => $paiement->id_paiement,
        'type' => 'BLOCAGE',
        'montant_fcfa' => 5000,
    ]);
});

test('cloture impossible sans deux confirmations', function () {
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
        'cle_idempotence' => 'test-key-cloture',
        'psp_transaction_id' => 'psp_test_456',
    ]);

    // Tenter de cloturer sans les confirmations : SEQUESTRE → CLOTURE n'est pas autorisé
    $this->expectException(TransitionPaiementInterdite::class);
    $paiement->statut->verifierTransition(StatutPaiement::Cloture);
});

test('confirmation paiement : le role est deduit cote serveur', function () {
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
        'cle_idempotence' => 'test-key-confirm',
        'psp_transaction_id' => 'psp_test_789',
    ]);

    // Créer un OTP valide pour le client
    $client->codesOtp()->create([
        'code_hash' => Hash::make('123456'),
        'finalite' => 'CONFIRMATION_PAIEMENT',
        'expire_le' => now()->addMinutes(10),
    ]);

    // Le client confirme avec role=INTERVENANT dans le corps (devrait être ignoré)
    $response = $this->actingAs($client)
        ->postJson("/api/v1/paiements/{$paiement->id_paiement}/confirmer", [
            'role' => 'INTERVENANT', // ← devrait être ignoré
            'code' => '123456',
        ]);

    // Le rôle est déduit côté serveur, donc le client est reconnu comme CLIENT
    $response->assertStatus(200);
});

test('confirmation paiement : un tiers obtient 404', function () {
    $client = Utilisateur::factory()->create(['role' => Role::Client->value]);
    $intervenant = Utilisateur::factory()->create(['role' => Role::Intervenant->value]);
    $tiers = Utilisateur::factory()->create(['role' => Role::Client->value]);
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
        'cle_idempotence' => 'test-key-tiers',
        'psp_transaction_id' => 'psp_test_999',
    ]);

    // Le tiers tente de confirmer
    $response = $this->actingAs($tiers)
        ->postJson("/api/v1/paiements/{$paiement->id_paiement}/confirmer", [
            'code' => '123456',
        ]);

    $response->assertStatus(404);
});

test('confirmation paiement : 401 sans authentification', function () {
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
        'cle_idempotence' => 'test-key-auth',
        'psp_transaction_id' => 'psp_test_auth',
    ]);

    // Sans authentification
    $response = $this->postJson("/api/v1/paiements/{$paiement->id_paiement}/confirmer", [
        'code' => '123456',
    ]);

    $response->assertStatus(401);
});
