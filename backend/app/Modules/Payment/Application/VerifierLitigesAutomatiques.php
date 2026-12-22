<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Infrastructure\Models\Litige;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use Illuminate\Support\Facades\DB;

final class VerifierLitigesAutomatiques
{
    /**
     * Vérifie les paiements en ATTENTE_CONFIRMATION dont le délai est dépassé
     * et ouvre automatiquement un litige.
     */
    public function executer(): int
    {
        $delaiHeures = (int) config('parametres.delai_litige_heures', 48);

        return DB::transaction(function () use ($delaiHeures): int {
            $paiementsEnAttente = Paiement::where('statut', StatutPaiement::AttenteConfirmation->value)
                ->where('versement_envoye_le', '<=', now()->subHours($delaiHeures))
                ->whereDoesntHave('litige', function ($query) {
                    $query->where('statut', 'OUVERT');
                })
                ->get();

            $compteur = 0;

            foreach ($paiementsEnAttente as $paiement) {
                // Transition vers LITIGE
                $paiement->statut->verifierTransition(StatutPaiement::Litige);
                $paiement->statut = StatutPaiement::Litige;
                $paiement->save();

                // Créer le litige
                Litige::query()->create([
                    'paiement_id' => $paiement->id_paiement,
                    'statut' => 'OUVERT',
                    'motif' => 'Délai de confirmation dépassé (versement non reçu)',
                ]);

                $compteur++;
            }

            return $compteur;
        });
    }
}
