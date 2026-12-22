<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Domain\PaiementCloture;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\ConfirmationPaiement;
use App\Modules\Payment\Infrastructure\Models\Ecriture;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\LecteurMission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class ConfirmerPaiement
{
    public function __construct(private readonly LecteurMission $lecteurMission) {}

    /**
     * @throws ModelNotFoundException
     * @throws TransitionPaiementInterdite
     */
    public function executer(int $paiementId, string $role, int $utilisateurId): Paiement
    {
        return DB::transaction(function () use ($paiementId, $role, $utilisateurId): Paiement {
            $paiement = Paiement::whereKey($paiementId)->lockForUpdate()->firstOrFail();

            // Vérifier que le rôle est valide
            if (! in_array($role, ['CLIENT', 'INTERVENANT'], true)) {
                throw new \InvalidArgumentException('Rôle invalide');
            }

            // Vérifier que l'utilisateur est le client ou l'intervenant de la mission
            $mission = $this->lecteurMission->lire((int) $paiement->mission_id, verrouiller: true);
            if ($mission === null) {
                throw new ModelNotFoundException;
            }
            if ($role === 'CLIENT' && $mission->clientId !== $utilisateurId) {
                throw new \RuntimeException('Vous n\'êtes pas le client de cette mission');
            }
            if ($role === 'INTERVENANT' && $mission->intervenantId !== $utilisateurId) {
                throw new \RuntimeException('Vous n\'êtes pas l\'intervenant de cette mission');
            }

            // Vérifier que cette confirmation n'existe pas déjà
            $confirmationExistante = ConfirmationPaiement::where('paiement_id', $paiementId)
                ->where('role', $role)
                ->exists();

            if ($confirmationExistante) {
                throw new \RuntimeException('Ce rôle a déjà confirmé ce paiement');
            }

            // Enregistrer la confirmation
            ConfirmationPaiement::query()->create([
                'paiement_id' => $paiementId,
                'role' => $role,
                'confirme_le' => now(),
            ]);

            // Le client confirme → VERSEMENT_ENVOYE
            if ($role === 'CLIENT' && $paiement->statut === StatutPaiement::Sequestre) {
                $paiement->statut->verifierTransition(StatutPaiement::VersementEnvoye);
                $paiement->statut = StatutPaiement::VersementEnvoye;
                $paiement->versement_envoye_le = now();
                $paiement->save();
            }

            // L'intervenant confirme (après être passé en ATTENTE_CONFIRMATION) → CLOTURE
            if ($role === 'INTERVENANT' && $paiement->statut === StatutPaiement::AttenteConfirmation) {
                $paiement->statut->verifierTransition(StatutPaiement::Cloture);
                $paiement->statut = StatutPaiement::Cloture;
                $paiement->cloture_le = now();
                $paiement->save();

                // Créer l'écriture de libération
                Ecriture::query()->create([
                    'paiement_id' => $paiement->id_paiement,
                    'type' => 'LIBERATION',
                    'montant_fcfa' => $paiement->montant_fcfa,
                    'description' => 'Fonds libérés après double confirmation',
                ]);

                event(new PaiementCloture((int) $paiement->mission_id));
            }

            return $paiement;
        });
    }
}
