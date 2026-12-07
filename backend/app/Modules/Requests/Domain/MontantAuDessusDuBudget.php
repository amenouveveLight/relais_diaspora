<?php

namespace App\Modules\Requests\Domain;

use DomainException;

final class MontantAuDessusDuBudget extends DomainException
{
    public function __construct()
    {
        parent::__construct('Le montant dépasse le budget maximum de la demande.');
    }
}
