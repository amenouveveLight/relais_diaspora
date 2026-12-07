<?php

namespace App\Modules\Requests\Domain;

use DomainException;

final class DemandeDUnAutre extends DomainException
{
    public function __construct()
    {
        parent::__construct('Cette demande ne vous appartient pas.');
    }
}
