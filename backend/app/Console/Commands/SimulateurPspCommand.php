<?php

namespace App\Console\Commands;

use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Payment\Infrastructure\Services\PspSignatureService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

#[Signature('psp:simuler {scenario} {reference?}')]
#[Description('Simule le comportement du PSP pour tester les webhooks')]
class SimulateurPspCommand extends Command
{
    private const SCENARIOS = [
        'succes' => 'Confirme les fonds, puis confirme le versement',
        'echec' => 'Refuse les fonds',
        'retard' => 'Simule un délai avant confirmation (via job)',
        'rejeu' => 'Renvoie le même webhook pour tester l\'idempotence',
    ];

    public function __construct(
        private readonly PspSignatureService $signatureService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $scenario = $this->argument('scenario');

        if (! array_key_exists($scenario, self::SCENARIOS)) {
            $this->error('Scénario invalide. Options: '.implode(', ', array_keys(self::SCENARIOS)));

            return self::FAILURE;
        }

        $this->info("Scénario: {$scenario} - ".self::SCENARIOS[$scenario]);

        $reference = $this->argument('reference');

        if (! $reference) {
            // Si pas de référence, on prend le dernier paiement
            $paiement = Paiement::query()->latest('initie_le')->first();

            if (! $paiement) {
                $this->error('Aucun paiement trouvé. Fournissez une référence ou créez un paiement d\'abord.');

                return self::FAILURE;
            }

            $reference = $paiement->cle_idempotence;
            $this->info("Référence automatique: {$reference}");
        }

        $paiement = Paiement::where('cle_idempotence', $reference)->first();

        if (! $paiement) {
            $this->error("Aucun paiement trouvé avec la référence: {$reference}");

            return self::FAILURE;
        }

        $pspTransactionId = $paiement->psp_transaction_id;

        if (! $pspTransactionId) {
            $this->error('Ce paiement n\'a pas de psp_transaction_id. Le PSP n\'a pas été initialisé.');

            return self::FAILURE;
        }

        return match ($scenario) {
            'succes' => $this->simulerSucces($pspTransactionId),
            'echec' => $this->simulerEchec($pspTransactionId),
            'retard' => $this->simulerRetard($pspTransactionId),
            'rejeu' => $this->simulerRejeu($pspTransactionId),
        };
    }

    private function simulerSucces(string $pspTransactionId): int
    {
        $this->info('1. Envoi webhook FONDS_CONFIRMES...');

        $result1 = $this->envoyerWebhook('FONDS_CONFIRMES', $pspTransactionId);

        if ($result1 !== self::SUCCESS) {
            return $result1;
        }

        $this->info('   Pause de 2 secondes avant VERSEMENT_CONFIRMÉ...');
        sleep(2);

        $this->info('2. Envoi webhook VERSEMENT_CONFIRME...');

        return $this->envoyerWebhook('VERSEMENT_CONFIRME', $pspTransactionId);
    }

    private function simulerEchec(string $pspTransactionId): int
    {
        $this->info('Envoi webhook FONDS_REFUSES...');

        return $this->envoyerWebhook('FONDS_REFUSES', $pspTransactionId);
    }

    private function simulerRetard(string $pspTransactionId): int
    {
        $this->warn('Le scénario RETARD doit être testé via la tâche planifiée de vérification des litiges automatiques.');
        $this->info('Utilisez: php artisan schedule:run pour exécuter la vérification.');

        // On envoie quand même FONDS_CONFIRMES pour permettre le test du délai
        $this->info('Envoi webhook FONDS_CONFIRMES (pour permettre le test du délai)...');

        return $this->envoyerWebhook('FONDS_CONFIRMES', $pspTransactionId);
    }

    private function simulerRejeu(string $pspTransactionId): int
    {
        $this->info('Envoi du même webhook FONDS_CONFIRMES deux fois...');
        $eventId = Str::uuid()->toString();

        $this->info('  Premier envoi...');
        $result1 = $this->envoyerWebhook('FONDS_CONFIRMES', $pspTransactionId, $eventId);

        if ($result1 !== self::SUCCESS) {
            return $result1;
        }

        $this->info('  Second envoi (idempotence)...');

        return $this->envoyerWebhook('FONDS_CONFIRMES', $pspTransactionId, $eventId);
    }

    private function envoyerWebhook(
        string $typeEvenement,
        string $pspTransactionId,
        ?string $eventId = null,
    ): int {
        $eventId ??= Str::uuid()->toString();
        $timestamp = $this->signatureService->genererTimestamp();

        $payload = [
            'event_id' => $eventId,
            'type' => $typeEvenement,
            'psp_transaction_id' => $pspTransactionId,
            'timestamp' => $timestamp,
        ];

        $body = json_encode($payload);
        $signature = $this->signatureService->genererSignature($timestamp, $body);

        $webhookUrl = config('app.url').'/api/v1/webhooks/psp';

        $this->info("  URL: {$webhookUrl}");
        $this->info("  Event ID: {$eventId}");
        $this->info("  Type: {$typeEvenement}");

        try {
            $response = Http::withHeaders([
                'X-PSP-Signature' => $signature,
                'X-PSP-Timestamp' => $timestamp,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->post($webhookUrl, $payload);

            $this->info("  Status: {$response->status()}");
            $this->info("  Body: {$response->body()}");

            if ($response->successful()) {
                $this->info('  ✓ Webhook traité avec succès');

                return self::SUCCESS;
            }

            $this->error('  ✗ Échec du webhook');

            return self::FAILURE;
        } catch (\Exception $e) {
            $this->error("  ✗ Erreur: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
