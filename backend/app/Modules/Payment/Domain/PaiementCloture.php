<?php

namespace App\Modules\Payment\Domain;

final readonly class PaiementCloture
{
    public function __construct(public int $missionId) {}
}
