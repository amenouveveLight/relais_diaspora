<?php

namespace App\Modules\Requests\Domain;

use DomainException;

final class IntervenantNonValide extends DomainException
{
    public function __construct()
    {
        parent::__construct("Votre profil d'intervenant doit être validé pour faire une offre.");
    }
}
