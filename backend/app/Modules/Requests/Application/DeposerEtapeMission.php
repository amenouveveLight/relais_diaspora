<?php

namespace App\Modules\Requests\Application;

use App\Modules\Identity\Domain\Role;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class DeposerEtapeMission
{
    public function __construct(private readonly TransitionnerMission $transitionner) {}

    public function executer(int $missionId, int $intervenantId, string $description): Mission
    {
        return $this->transitionner->executer(
            $missionId,
            StatutMission::PreuveDeposee,
            $intervenantId,
            Role::Intervenant,
            $description
        );
    }
}
