<?php

namespace App\Modules\Payment\Domain;

final readonly class FondsSequestres
{
    public function __construct(public int $missionId) {}
}
