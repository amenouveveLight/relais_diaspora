<?php

namespace App\Modules\Payment\Application;

use App\Modules\Identity\Domain\FinaliteOtp;
use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\VerificateurOtp;
use App\Modules\Payment\Domain\UtilisateurNonAutoriseException;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\LecteurMission;
use Illuminate\Database\Eloquent\ModelNotFoundException;

final class ConfirmerPaiementAvecOtp
{
    public function __construct(
        private readonly VerificateurOtp $verifierOtp,
        private readonly ConfirmerPaiement $confirmerPaiement,
        private readonly LecteurMission $lecteurMission,
    ) {}

    /**
     * @throws UtilisateurNonAutoriseException
     * @throws \RuntimeException
     */
    public function executer(int $paiementId, string $code, int $utilisateurId): Paiement
    {
        // Récupérer le paiement et la mission pour déduire le rôle
        $paiement = Paiement::whereKey($paiementId)->firstOrFail();
        $mission = $this->lecteurMission->lire((int) $paiement->mission_id);

        if ($mission === null) {
            throw new ModelNotFoundException;
        }

        // Déduire le rôle : utilisateur = client de la mission → CLIENT ; intervenant retenu → INTERVENANT
        if ($mission->clientId === $utilisateurId) {
            $role = Role::Client->value;
        } elseif ($mission->intervenantId === $utilisateurId) {
            $role = Role::Intervenant->value;
        } else {
            throw new UtilisateurNonAutoriseException('L\'utilisateur n\'est ni le client ni l\'intervenant de cette mission.');
        }

        // Vérifier l'OTP
        $this->verifierOtp->executer($utilisateurId, $code, FinaliteOtp::ConfirmationPaiement);

        // Confirmer le paiement
        return $this->confirmerPaiement->executer($paiementId, $role, $utilisateurId);
    }
}
