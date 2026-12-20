<?php

namespace App\Modules\Payment\Application;

use App\Modules\Identity\Application\VerifierOtp;
use App\Modules\Identity\Domain\FinaliteOtp;
use App\Modules\Identity\Domain\Role;
use App\Modules\Payment\Domain\UtilisateurNonAutoriseException;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class ConfirmerPaiementAvecOtp
{
    public function __construct(
        private readonly VerifierOtp $verifierOtp,
        private readonly ConfirmerPaiement $confirmerPaiement,
    ) {}

    /**
     * @throws UtilisateurNonAutoriseException
     * @throws \RuntimeException
     */
    public function executer(int $paiementId, string $code, int $utilisateurId): Paiement
    {
        // Récupérer le paiement et sa mission pour déduire le rôle
        $paiement = Paiement::whereKey($paiementId)->firstOrFail();
        $mission = $paiement->mission;

        // Déduire le rôle : utilisateur = client de la mission → CLIENT ; intervenant retenu → INTERVENANT
        if ((int) $mission->client_id === $utilisateurId) {
            $role = Role::Client->value;
        } elseif ((int) $mission->intervenant_id === $utilisateurId) {
            $role = Role::Intervenant->value;
        } else {
            throw new UtilisateurNonAutoriseException('L\'utilisateur n\'est ni le client ni l\'intervenant de cette mission.');
        }

        // Vérifier l'OTP
        $this->verifierOtp->executer($utilisateurId, $code, FinaliteOtp::ConfirmationPaiement->value);

        // Confirmer le paiement
        return $this->confirmerPaiement->executer($paiementId, $role, $utilisateurId);
    }
}
