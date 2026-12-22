<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class TraiterVersementConfirme
{
    /**
     * @throws ModelNotFoundException
     * @throws TransitionPaiementInterdite
     */
    public function executer(string $pspTransactionId): Paiement
    {
        return DB::transaction(function () use ($pspTransactionId): Paiement {
            $paiement = Paiement::where('psp_transaction_id', $pspTransactionId)
                ->lockForUpdate()
                ->firstOrFail();

            $paiement->statut->verifierTransition(StatutPaiement::AttenteConfirmation);
            $paiement->statut = StatutPaiement::AttenteConfirmation;
            $paiement->save();

            return $paiement;
        });
    }
}
