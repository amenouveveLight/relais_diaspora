<?php

namespace App\Modules\Requests\Application;

final readonly class OffreADeposer
{
    public function __construct(
        public int $demandeId,
        public int $intervenantId,
        public string $proposition,
        public int $montant,
        public int $delaiJours,
    ) {}
}
