<?php

namespace Tests\Feature\Modules\Payment;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Infrastructure\Models\EvenementPsp;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;

uses(RefreshDatabase::class);

test('webhook avec signature valide traite l evenement', function () {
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
        'statut' => StatutPaiement::AttenteFonds,
        'montant_fcfa' => 5000,
        'cle_idempotence' => 'test-key-webhook',
        'psp_transaction_id' => 'psp_tx_123',
    ]);

    $secret = config('parametres.psp_webhook_secret');
    $timestamp = time();
    $payload = [
        'event_id' => 'evt_test_123',
        'type' => 'FONDS_CONFIRMES',
        'psp_transaction_id' => 'psp_tx_123',
    ];
    $body = json_encode($payload);
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

    Config::set('parametres.tolerance_webhook_secondes', 300);

    $response = $this->postJson('/api/v1/webhooks/psp', $payload, [
        'X-PSP-Signature' => $signature,
        'X-PSP-Timestamp' => (string) $timestamp,
    ]);

    $response->assertStatus(200);

    $this->assertDatabaseHas('evenements_psp', [
        'event_id' => 'evt_test_123',
        'type_evenement' => 'FONDS_CONFIRMES',
    ]);
});

test('webhook rejoue avec meme event_id na pas deffet', function () {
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
        'cle_idempotence' => 'test-key-rejoue',
        'psp_transaction_id' => 'psp_tx_456',
    ]);

    // Créer l'événement une première fois
    EvenementPsp::factory()->create([
        'event_id' => 'evt_rejoue_123',
        'type_evenement' => 'FONDS_CONFIRMES',
    ]);

    $secret = config('parametres.psp_webhook_secret');
    $timestamp = time();
    $payload = [
        'event_id' => 'evt_rejoue_123',
        'type' => 'FONDS_CONFIRMES',
        'psp_transaction_id' => 'psp_tx_456',
    ];
    $body = json_encode($payload);
    $signature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

    $response = $this->postJson('/api/v1/webhooks/psp', $payload, [
        'X-PSP-Signature' => $signature,
        'X-PSP-Timestamp' => (string) $timestamp,
    ]);

    $response->assertStatus(200);

    // Vérifier qu'il n'y a qu'un seul événement
    $this->assertDatabaseCount('evenements_psp', 1);
});

test('webhook avec mauvaise signature retourne 401', function () {
    $payload = [
        'event_id' => 'evt_bad_sig',
        'type' => 'FONDS_CONFIRMES',
        'psp_transaction_id' => 'psp_tx_789',
    ];

    $response = $this->postJson('/api/v1/webhooks/psp', $payload, [
        'X-PSP-Signature' => 'bad_signature',
        'X-PSP-Timestamp' => (string) time(),
    ]);

    $response->assertStatus(401);
});

test('webhook avec horodatage ancien retourne 401', function () {
    $secret = config('parametres.psp_webhook_secret');
    $oldTimestamp = time() - 400; // 400 secondes dans le passé
    $payload = [
        'event_id' => 'evt_old_ts',
        'type' => 'FONDS_CONFIRMES',
        'psp_transaction_id' => 'psp_tx_000',
    ];
    $body = json_encode($payload);
    $signature = hash_hmac('sha256', $oldTimestamp.'.'.$body, $secret);

    Config::set('parametres.tolerance_webhook_secondes', 300);

    $response = $this->postJson('/api/v1/webhooks/psp', $payload, [
        'X-PSP-Signature' => $signature,
        'X-PSP-Timestamp' => (string) $oldTimestamp,
    ]);

    $response->assertStatus(401);
});

test('webhook sans signature retourne 401', function () {
    $payload = [
        'event_id' => 'evt_no_sig',
        'type' => 'FONDS_CONFIRMES',
    ];

    $response = $this->postJson('/api/v1/webhooks/psp', $payload);

    $response->assertStatus(401);
});

test('webhook sans timestamp retourne 401', function () {
    $payload = [
        'event_id' => 'evt_no_ts',
        'type' => 'FONDS_CONFIRMES',
    ];

    $response = $this->postJson('/api/v1/webhooks/psp', $payload, [
        'X-PSP-Signature' => 'some_signature',
    ]);

    $response->assertStatus(401);
});
