<?php

namespace App\Modules\Payment\Application\Ports;

interface PspClient
{
    /**
     * Initialise un paiement auprès du PSP.
     *
     * @param  int  $montant  Montant en FCFA (entier, > 0)
     * @param  string  $reference  Référence unique du paiement
     * @return array{psp_transaction_id: string, redirect_url: string}
     */
    public function initialiserPaiement(int $montant, string $reference): array;
}
