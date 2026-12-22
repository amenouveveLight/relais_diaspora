<?php

namespace Tests\Feature\Payment;

use App\Modules\Payment\Application\Ports\PspClient;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Infrastructure\Services\PspClientSimulator;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Helpers\PaymentTestHelper;
use Tests\TestCase;

final class PspSimulatorIntegrationTest extends TestCase
{
    use PaymentTestHelper;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Configurer l'environnement pour utiliser le simulateur
        config(['services.psp_simulator.url' => 'http://psp-simulator:3000']);
        config(['services.psp_simulator.secret' => 'test-secret']);
        $this->app->bind(PspClient::class, PspClientSimulator::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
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

        /** @var Mission $mission */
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

        /** @var Mission $mission */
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

        /** @var Mission $mission */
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

        /** @var Mission $mission */
        $mission = $this->creerMissionAvecPaiement('reject');

        $this->assertEquals(StatutPaiement::AttenteFonds, $mission->paiement->statut);
        $this->assertEquals('psp_test-abc', $mission->paiement->psp_transaction_id);
    }

    public function test_simulateur_retourne_erreur_quand_configuration_manquante(): void
    {
        // Supprimer la configuration pour simuler l'absence
        config(['services.psp_simulator.url' => null]);
        config(['services.psp_simulator.secret' => null]);

        // Recréer l'instance avec la nouvelle configuration
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('PSP simulator configuration is missing.');

        new PspClientSimulator;
    }

    public function test_simulateur_retourne_erreur_quand_http_echoue(): void
    {
        Http::fake([
            'http://psp-simulator:3000/api/v1/payment/init' => Http::response(['error' => 'Service unavailable'], 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('PSP simulator payment initialization failed');

        $this->creerMissionAvecPaiement('http-fail');
    }
}
