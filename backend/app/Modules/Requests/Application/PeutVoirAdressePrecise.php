<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Infrastructure\Models\Demande;
use App\Modules\Requests\Infrastructure\Models\Offre;

final class PeutVoirAdressePrecise
{
    public function pour(int $utilisateurId, Demande $demande): bool
    {
        if ((int) $demande->demandeur_id === $utilisateurId) {
            return true;
        }

        return Offre::where('demande_id', $demande->id_demande)
            ->where('intervenant_id', $utilisateurId)
            ->where('statut', StatutOffre::Retenue->value)
            ->exists();
    }
}
