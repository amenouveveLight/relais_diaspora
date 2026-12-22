<?php

namespace App\Modules\Requests\Application;

use App\Modules\Payment\Domain\PaiementCloture;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class ConfirmerMissionApresPaiement
{
    public function handle(PaiementCloture $evenement): void
    {
        $mission = Mission::query()->whereKey($evenement->missionId)->lockForUpdate()->firstOrFail();
        $mission->statut = StatutMission::Confirmee;
        $mission->date_cloture = now();
        $mission->save();
    }
}
