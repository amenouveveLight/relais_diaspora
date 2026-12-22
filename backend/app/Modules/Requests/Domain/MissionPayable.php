<?php

namespace App\Modules\Requests\Domain;

final readonly class MissionPayable
{
    public function __construct(
        public int $id,
        public int $clientId,
        public int $intervenantId,
        public StatutMission $statut,
        public int $montantOffre,
    ) {}
}
