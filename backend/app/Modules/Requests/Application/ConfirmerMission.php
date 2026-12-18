<?php

namespace App\Modules\Requests\Application;

use App\Modules\Identity\Domain\Role;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class ConfirmerMission
{
    public function __construct(private readonly TransitionnerMission $transitionner) {}

    public function executer(int $missionId, int $clientId, string $codeRemise): Mission
    {
        return $this->transitionner->executer(
            $missionId,
            StatutMission::Confirmee,
            $clientId,
            Role::Client,
            'Réception confirmée par le client.',
            $codeRemise
        );
    }
}
