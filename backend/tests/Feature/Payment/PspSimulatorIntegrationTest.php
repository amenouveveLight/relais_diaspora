<?php

namespace Tests\Feature\Payment;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Payment\Application\InitierPaiement;
use App\Modules\Payment\Application\Ports\PspClient;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Database\Factories\DemandeFactory;
use Database\Factories\MissionFactory;
use Database\Factories\OffreFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class PspSimulatorIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private InitierPaiement $initierPaiement;

    protected function setUp(): void
    {
        parent::setUp();

        $this->initierPaiement = $this->app->make(InitierPaiement::class);

        // Configurer l'environnement pour utiliser le simulateur
        config(['services.psp_simulator.url' => 'http://psp-simulator:3000']);
        config(['services.psp_simulator.secret' => 'test-secret']);
    }

    public function test_scenario_succes_reference_prefix_success(): void
    {
        Http::fake([
            'http://psp-simulator:3000/api/v1/payment/init' => Http::response([
                'psp_transaction_id' => 'psp_test-123',
                'redirect_url' => 'https://simulator.psp.example.com/pay/psp_test-123',
                'status' => 'pending',
            ], 200),
        ]);

        $mission = $this->creerMissionAvecPaiement('success');

        $this->assertEquals(StatutPaiement::AttenteFonds, $mission->paiement->statut);
        $this->assertEquals('psp_test-123', $mission->paiement->psp_transaction_id);
    }

    public function test_scenario_echec_reference_prefix_fail(): void
    {
        Http::fake([
            'http://psp-simulator:3000/api/v1/payment/init' => Http::response([
                'psp_transaction_id' => 'psp_test-456',
                'redirect_url' => 'https://simulator.psp.example.com/pay/psp_test-456',
                'status' => 'pending',
            ], 200),
        ]);

        $mission = $this->creerMissionAvecPaiement('fail');

        $this->assertEquals(StatutPaiement::AttenteFonds, $mission->paiement->statut);
        $this->assertEquals('psp_test-456', $mission->paiement->psp_transaction_id);
    }

    public function test_scenario_retard_reference_prefix_delay(): void
    {
        Http::fake([
            'http://psp-simulator:3000/api/v1/payment/init' => Http::response([
                'psp_transaction_id' => 'psp_test-789',
                'redirect_url' => 'https://simulator.psp.example.com/pay/psp_test-789',
                'status' => 'pending',
            ], 200),
        ]);

        $mission = $this->creerMissionAvecPaiement('delay');

        $this->assertEquals(StatutPaiement::AttenteFonds, $mission->paiement->statut);
        $this->assertEquals('psp_test-789', $mission->paiement->psp_transaction_id);
    }

    public function test_scenario_rejeu_reference_prefix_reject(): void
    {
        Http::fake([
            'http://psp-simulator:3000/api/v1/payment/init' => Http::response([
                'psp_transaction_id' => 'psp_test-abc',
                'redirect_url' => 'https://simulator.psp.example.com/pay/psp_test-abc',
                'status' => 'pending',
            ], 200),
        ]);

        $mission = $this->creerMissionAvecPaiement('reject');

        $this->assertEquals(StatutPaiement::AttenteFonds, $mission->paiement->statut);
        $this->assertEquals('psp_test-abc', $mission->paiement->psp_transaction_id);
    }

    public function test_simulateur_retourne_erreur_quand_configuration_manquante(): void
    {
        config(['services.psp_simulator.url' => null]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('PSP simulator configuration is missing.');

        $this->app->make(PspClient::class);
    }

    public function test_simulateur_retourne_erreur_quand_http_echoue(): void
    {
        Http::fake([
            'http://psp-simulator:3000/api/v1/payment/init' => Http::response(['error' => 'Service unavailable'], 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('PSP simulator payment initialization failed');

        $this->creerMissionAvecPaiement('success');
    }

    private function creerMissionAvecPaiement(string $referencePrefix): Mission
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

        $cleIdempotence = $referencePrefix.'-'.fake()->uuid();
        $this->initierPaiement->executer(
            $mission->id_mission,
            $client->id_utilisateur,
            $cleIdempotence
        );

        $mission->refresh();

        return $mission;
    }
}
