<?php

namespace App\Modules\Requests\Domain;

use DomainException;

final class OffreSurSaDemande extends DomainException
{
    public function __construct()
    {
        parent::__construct('Vous ne pouvez pas répondre à votre propre demande.');
    }
}
