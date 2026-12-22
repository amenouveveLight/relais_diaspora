<?php

namespace App\Modules\Identity\Domain;

enum FinaliteOtp: string
{
    case Inscription = 'CONNEXION';
    case ReinitialisationMotDePasse = 'REINITIALISATION_MOT_DE_PASSE';
    case ConfirmationPaiement = 'CONFIRMATION_PAIEMENT';
}
