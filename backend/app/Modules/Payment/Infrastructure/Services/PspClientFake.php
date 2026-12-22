<?php

namespace App\Modules\Payment\Infrastructure\Services;

use App\Modules\Payment\Application\Ports\PspClient;

final class PspClientFake implements PspClient
{
    /** @var array<string, array{psp_transaction_id: string, redirect_url: string}> */
    private array $paiements = [];

    public function initialiserPaiement(int $montant, string $reference): array
    {
        $pspTransactionId = 'psp_'.$reference;

        $this->paiements[$reference] = [
            'psp_transaction_id' => $pspTransactionId,
            'redirect_url' => "https://fake-psp.example.com/pay/{$pspTransactionId}",
        ];

        return $this->paiements[$reference];
    }

    /**
     * Méthode utilitaire pour les tests : simule un webhook de confirmation de fonds.
     */
    public function simulerFondConfirme(string $reference): void
    {
        // Pour être utilisé dans les tests pour déclencher le webhook
    }

    /**
     * Méthode utilitaire pour les tests : simule un webhook de versement confirmé.
     */
    public function simulerVersementConfirme(string $reference): void
    {
        // Pour être utilisé dans les tests pour déclencher le webhook
    }
}
