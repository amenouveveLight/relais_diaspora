<?php

namespace App\Modules\Payment\Application;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\Ecriture;
use App\Modules\Payment\Infrastructure\Models\Litige;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class ResoudreLitige
{
    public const DECISION_VERSER = 'VERSER';

    public const DECISION_REMBOURSER = 'REMBOURSER';

    /**
     * @throws ModelNotFoundException
     * @throws TransitionPaiementInterdite
     */
    public function executer(int $litigeId, string $decision, int $decideParId, string $motif): Paiement
    {
        return DB::transaction(function () use ($litigeId, $decision, $decideParId, $motif): Paiement {
            $litige = Litige::whereKey($litigeId)->lockForUpdate()->firstOrFail();

            // Vérifier que le décideur est un RESPONSABLE
            $decideur = Utilisateur::whereKey($decideParId)->firstOrFail();
            $roleValue = $decideur->role instanceof \BackedEnum ? $decideur->role->value : $decideur->role;
            if ($roleValue !== Role::Responsable->value) {
                throw new \RuntimeException('Seul un RESPONSABLE peut résoudre un litige');
            }

            // Vérifier que le litige est ouvert
            if ($litige->statut !== 'OUVERT') {
                throw new \RuntimeException('Ce litige est déjà résolu');
            }

            $paiement = Paiement::whereKey($litige->paiement_id)->lockForUpdate()->firstOrFail();

            if ($decision === self::DECISION_VERSER) {
                // Verser → LIBERATION, CLOTURE
                $paiement->statut->verifierTransition(StatutPaiement::Cloture);
                $paiement->statut = StatutPaiement::Cloture;
                $paiement->cloture_le = now();
                $paiement->save();

                Ecriture::query()->create([
                    'paiement_id' => $paiement->id_paiement,
                    'type' => 'LIBERATION',
                    'montant_fcfa' => $paiement->montant_fcfa,
                    'description' => 'Fonds libérés suite à décision de litige',
                ]);

                // Passer la mission en CONFIRMEE
                $mission = Mission::whereKey($paiement->mission_id)->firstOrFail();
                $mission->statut = StatutMission::Confirmee;
                $mission->date_cloture = now();
                $mission->save();
            } elseif ($decision === self::DECISION_REMBOURSER) {
                // Rembourser → REMBOURSEMENT, REMBOURSE
                $paiement->statut->verifierTransition(StatutPaiement::Rembourse);
                $paiement->statut = StatutPaiement::Rembourse;
                $paiement->cloture_le = now();
                $paiement->save();

                Ecriture::query()->create([
                    'paiement_id' => $paiement->id_paiement,
                    'type' => 'REMBOURSEMENT',
                    'montant_fcfa' => $paiement->montant_fcfa,
                    'description' => 'Remboursement suite à décision de litige',
                ]);

                // Passer la mission en ANNULEE
                $mission = Mission::whereKey($paiement->mission_id)->firstOrFail();
                $mission->statut = StatutMission::Annulee;
                $mission->date_cloture = now();
                $mission->save();
            } else {
                throw new \InvalidArgumentException('Décision invalide');
            }

            // Mettre à jour le litige
            $litige->statut = 'RESOLU';
            $litige->motif = $motif;
            $litige->decide_par = $decideParId;
            $litige->decide_le = now();
            $litige->save();

            return $paiement;
        });
    }
}
