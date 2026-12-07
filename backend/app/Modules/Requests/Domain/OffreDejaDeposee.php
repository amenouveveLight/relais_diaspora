<?php

namespace App\Modules\Requests\Domain;

use DomainException;

final class OffreDejaDeposee extends DomainException
{
    public function __construct()
    {
        parent::__construct('Vous avez déjà fait une offre sur cette demande.');
    }
}
