<?php

namespace App\Modules\Payment\Domain;

final readonly class PaiementRembourse
{
    public function __construct(public int $missionId) {}
}
