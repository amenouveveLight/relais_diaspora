<?php

namespace App\Modules\Requests\Domain;

use DomainException;

final class OffreIndisponible extends DomainException
{
    public function __construct()
    {
        parent::__construct('Cette offre n\'est plus disponible.');
    }
}
