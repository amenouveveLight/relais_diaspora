<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\DecisionDejaPrise;
use App\Modules\Identity\Domain\StatutValidation;
use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\DB;

final class DeciderValidationIntervenant
{
    /** @throws DecisionDejaPrise */
    public function executer(ProfilIntervenant $profil, Utilisateur $responsable, StatutValidation $decision): ProfilIntervenant
    {
        return DB::transaction(function () use ($profil, $responsable, $decision): ProfilIntervenant {
            $courant = ProfilIntervenant::whereKey($profil->getKey())->lockForUpdate()->firstOrFail();

            if ($courant->statut_validation !== StatutValidation::EnAttente) {
                throw new DecisionDejaPrise;
            }

            $courant->forceFill([
                'statut_validation' => $decision,
                'valide_par' => $responsable->getKey(),
                'valide_le' => now(),
            ])->save();

            return $courant;
        });
    }
}
