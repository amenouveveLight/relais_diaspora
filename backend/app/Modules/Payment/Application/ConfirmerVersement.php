<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class ConfirmerVersement
{
    /**
     * @throws ModelNotFoundException
     * @throws TransitionPaiementInterdite
     */
    public function executer(string $pspTransactionId, string $referenceVersement): Paiement
    {
        return DB::transaction(function () use ($pspTransactionId): Paiement {
            $paiement = Paiement::where('psp_transaction_id', $pspTransactionId)
                ->lockForUpdate()
                ->firstOrFail();

            $paiement->statut->verifierTransition(StatutPaiement::VersementEnvoye);
            $paiement->statut = StatutPaiement::VersementEnvoye;
            $paiement->versement_envoye_le = now();
            $paiement->save();

            return $paiement;
        });
    }
}
