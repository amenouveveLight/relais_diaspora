<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\Ecriture;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class ConfirmerFonds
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

            $paiement->statut->verifierTransition(StatutPaiement::Sequestre);
            $paiement->statut = StatutPaiement::Sequestre;
            $paiement->save();

            // Créer l'écriture de blocage
            Ecriture::query()->create([
                'paiement_id' => $paiement->id_paiement,
                'type' => 'BLOCAGE',
                'montant_fcfa' => $paiement->montant_fcfa,
                'description' => 'Fonds bloqués lors de la confirmation',
            ]);

            // Passer la mission en EN_COURS
            $mission = Mission::whereKey($paiement->mission_id)->firstOrFail();
            $mission->statut = StatutMission::EnCours;
            $mission->date_debut = now();
            $mission->save();

            return $paiement;
        });
    }
}
