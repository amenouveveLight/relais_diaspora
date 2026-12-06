<?php

namespace App\Modules\Identity\Domain;

enum FinaliteOtp: string
{
    case Inscription = 'CONNEXION';
    case ReinitialisationMotDePasse = 'CONFIRMATION_PAIEMENT';
}
