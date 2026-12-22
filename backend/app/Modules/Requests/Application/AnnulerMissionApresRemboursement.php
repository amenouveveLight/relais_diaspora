<?php

namespace App\Modules\Requests\Application;

use App\Modules\Payment\Domain\PaiementRembourse;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;

final class AnnulerMissionApresRemboursement
{
    public function handle(PaiementRembourse $evenement): void
    {
        $mission = Mission::query()->whereKey($evenement->missionId)->lockForUpdate()->firstOrFail();
        $mission->statut = StatutMission::Annulee;
        $mission->date_cloture = now();
        $mission->save();
    }
}
