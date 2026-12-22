<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Infrastructure\Models\ConfirmationPaiement;
use App\Modules\Payment\Infrastructure\Models\Ecriture;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class ConfirmerPaiement
{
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
            $mission = Mission::whereKey($paiement->mission_id)->firstOrFail();
            if ($role === 'CLIENT' && (int) $mission->client_id !== $utilisateurId) {
                throw new \RuntimeException('Vous n\'êtes pas le client de cette mission');
            }
            if ($role === 'INTERVENANT' && (int) $mission->intervenant_id !== $utilisateurId) {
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

                // Passer la mission en CONFIRMEE
                $mission = Mission::whereKey($paiement->mission_id)->firstOrFail();
                $mission->statut = StatutMission::Confirmee;
                $mission->date_cloture = now();
                $mission->save();
            }

            return $paiement;
        });
    }
}
