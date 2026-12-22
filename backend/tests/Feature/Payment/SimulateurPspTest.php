<?php

namespace Tests\Feature\Payment;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Payment\Application\InitierPaiement;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Payment\Infrastructure\Services\PspSignatureService;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Database\Factories\DemandeFactory;
use Database\Factories\MissionFactory;
use Database\Factories\OffreFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SimulateurPspTest extends TestCase
{
    use RefreshDatabase;

    private InitierPaiement $initierPaiement;

    private PspSignatureService $signatureService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->initierPaiement = $this->app->make(InitierPaiement::class);
        $this->signatureService = $this->app->make(PspSignatureService::class);

        // Mock HTTP pour le webhook
        Http::fake();
    }

    public function test_simulateur_scenario_succes_envoie_deux_webhooks(): void
    {
        // 1. Créer une mission et un paiement
        $mission = $this->creerMissionAvecPaiement();
        $paiement = $mission->paiement;

        $this->assertEquals(StatutPaiement::AttenteFonds, $paiement->statut);

        // 2. Réinitialiser le mock HTTP
        Http::fake();

        // 3. Simuler le scénario succès
        $this->artisan('psp:simuler', [
            'scenario' => 'succes',
            'reference' => $paiement->cle_idempotence,
        ])->assertExitCode(0);

        // 4. Vérifier que les deux webhooks ont été envoyés
        Http::assertSentCount(2);

        // 5. Vérifier le premier webhook (FONDS_CONFIRMES)
        Http::assertSent(function ($request) {
            return $request->url() === config('app.url').'/api/v1/webhooks/psp'
                && $request['type'] === 'FONDS_CONFIRMES'
                && isset($request['event_id'])
                && isset($request['psp_transaction_id']);
        });

        // 6. Vérifier le second webhook (VERSEMENT_CONFIRME)
        Http::assertSent(function ($request) {
            return $request['type'] === 'VERSEMENT_CONFIRME';
        });
    }

    public function test_simulateur_scenario_echec_envoie_webhook_refus(): void
    {
        $mission = $this->creerMissionAvecPaiement();
        $paiement = $mission->paiement;

        Http::fake();

        $this->artisan('psp:simuler', [
            'scenario' => 'echec',
            'reference' => $paiement->cle_idempotence,
        ])->assertExitCode(0);

        Http::assertSentCount(1);
        Http::assertSent(function ($request) {
            return $request['type'] === 'FONDS_REFUSES';
        });
    }

    public function test_simulateur_scenario_rejeu_envoie_meme_webhook_deux_fois(): void
    {
        $mission = $this->creerMissionAvecPaiement();
        $paiement = $mission->paiement;

        Http::fake();

        $this->artisan('psp:simuler', [
            'scenario' => 'rejeu',
            'reference' => $paiement->cle_idempotence,
        ])->assertExitCode(0);

        Http::assertSentCount(2);

        // Les deux requêtes doivent avoir le même event_id (idempotence)
        $eventIds = [];
        Http::assertSent(function ($request) use (&$eventIds) {
            $eventIds[] = $request['event_id'];

            return $request['type'] === 'FONDS_CONFIRMES';
        });

        $this->assertCount(2, $eventIds);
        $this->assertEquals($eventIds[0], $eventIds[1], 'Les deux webhooks doivent avoir le même event_id');
    }

    public function test_simulateur_avec_reference_inexistante_echoue(): void
    {
        // Créer d'abord un paiement pour que la table existe
        $mission = $this->creerMissionAvecPaiement();

        $this->artisan('psp:simuler', [
            'scenario' => 'succes',
            'reference' => 'reference_inexistante',
        ])->assertExitCode(1);
    }

    public function test_simulateur_sans_reference_utilise_dernier_paiement(): void
    {
        $mission = $this->creerMissionAvecPaiement();
        $paiement = $mission->paiement;

        // Effacer le mock HTTP pour ce test
        Http::fake();

        $this->artisan('psp:simuler', [
            'scenario' => 'succes',
        ])->assertExitCode(0);

        Http::assertSentCount(2);
    }

    public function test_simulateur_scenario_invalide_echoue(): void
    {
        $this->artisan('psp:simuler', [
            'scenario' => 'scenario_invalide',
        ])->assertExitCode(1);
    }

    public function test_signature_webhook_est_correcte(): void
    {
        $secret = config('parametres.psp_webhook_secret');
        $timestamp = $this->signatureService->genererTimestamp();
        $body = json_encode(['test' => 'data']);
        $signature = $this->signatureService->genererSignature($timestamp, $body);

        $expectedSignature = hash_hmac('sha256', $timestamp.'.'.$body, $secret);

        $this->assertEquals($expectedSignature, $signature);
    }

    public function test_webhook_inclut_entetes_requis(): void
    {
        $mission = $this->creerMissionAvecPaiement();
        $paiement = $mission->paiement;

        Http::fake();

        $this->artisan('psp:simuler', [
            'scenario' => 'succes',
            'reference' => $paiement->cle_idempotence,
        ])->assertExitCode(0);

        Http::assertSent(function ($request) {
            return $request->hasHeader('X-PSP-Signature')
                && $request->hasHeader('X-PSP-Timestamp')
                && $request->hasHeader('Content-Type')
                && $request->hasHeader('Accept');
        });
    }

    public function test_event_id_est_uuid(): void
    {
        $mission = $this->creerMissionAvecPaiement();
        $paiement = $mission->paiement;

        Http::fake();

        $this->artisan('psp:simuler', [
            'scenario' => 'succes',
            'reference' => $paiement->cle_idempotence,
        ])->assertExitCode(0);

        Http::assertSent(function ($request) {
            $eventId = $request['event_id'] ?? null;

            return $eventId !== null && Str::isUuid($eventId);
        });
    }

    private function creerMissionAvecPaiement(): Mission
    {
        $client = Utilisateur::factory()->create();
        $intervenant = Utilisateur::factory()->create();

        $demande = DemandeFactory::new()->create([
            'demandeur_id' => $client->id_utilisateur,
        ]);

        $mission = MissionFactory::new()->create([
            'demande_id' => $demande->id_demande,
            'client_id' => $client->id_utilisateur,
            'intervenant_id' => $intervenant->id_utilisateur,
            'statut' => StatutMission::Attribuee,
        ]);

        $offre = OffreFactory::new()->create([
            'demande_id' => $demande->id_demande,
            'intervenant_id' => $intervenant->id_utilisateur,
            'montant' => 15000,
        ]);

        $mission->offre_id = $offre->id_offre;
        $mission->save();

        $cleIdempotence = Str::uuid()->toString();
        $paiement = $this->initierPaiement->executer(
            $mission->id_mission,
            $client->id_utilisateur,
            $cleIdempotence
        );

        $mission->refresh();

        return $mission;
    }
}
