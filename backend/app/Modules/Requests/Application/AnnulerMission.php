<?php

namespace App\Modules\Requests\Application;

use App\Modules\Identity\Domain\Role;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class AnnulerMission
{
    public function __construct(private readonly TransitionnerMission $transitionner) {}

    public function executer(int $missionId, int $acteurId, Role $role, ?string $raison = null): Mission
    {
        return $this->transitionner->executer(
            $missionId,
            StatutMission::Annulee,
            $acteurId,
            $role,
            $raison
        );
    }
}
