<?php

namespace App\Modules\Requests\Domain;

interface LecteurMission
{
    public function lire(int $missionId, bool $verrouiller = false): ?MissionPayable;
}
