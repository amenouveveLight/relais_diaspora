<?php

namespace App\Modules\Requests\Domain;

use DomainException;

final class DemandeFermee extends DomainException
{
    public function __construct()
    {
        parent::__construct('Cette demande n\'accepte plus d\'offres.');
    }
}
