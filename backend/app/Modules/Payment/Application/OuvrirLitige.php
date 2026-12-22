<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Domain\LitigeDejaOuvertException;
use App\Modules\Payment\Domain\LitigeTropTardException;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\Litige;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class OuvrirLitige
{
    /**
     * @throws ModelNotFoundException
     * @throws TransitionPaiementInterdite
     * @throws LitigeDejaOuvertException
     * @throws LitigeTropTardException
     */
    public function executer(int $paiementId, ?string $motif = null): Litige
    {
        return DB::transaction(function () use ($paiementId, $motif): Litige {
            $paiement = Paiement::whereKey($paiementId)->lockForUpdate()->firstOrFail();

            // Vérifier qu'il n'y a pas déjà un litige ouvert
            $litigeOuvert = Litige::where('paiement_id', $paiementId)
                ->where('statut', 'OUVERT')
                ->exists();

            if ($litigeOuvert) {
                throw new LitigeDejaOuvertException('Un litige est déjà ouvert pour ce paiement');
            }

            // Seuls SEQUESTRE et ATTENTE_CONFIRMATION peuvent ouvrir un litige
            if (! in_array($paiement->statut, [StatutPaiement::Sequestre, StatutPaiement::AttenteConfirmation], true)) {
                throw new LitigeTropTardException('Seuls les paiements en SEQUESTRE ou ATTENTE_CONFIRMATION peuvent faire l\'objet d\'un litige');
            }

            // Transition vers LITIGE
            $paiement->statut->verifierTransition(StatutPaiement::Litige);
            $paiement->statut = StatutPaiement::Litige;
            $paiement->save();

            // Créer le litige
            $litige = Litige::query()->create([
                'paiement_id' => $paiementId,
                'statut' => 'OUVERT',
                'motif' => $motif,
            ]);

            return $litige;
        });
    }
}
