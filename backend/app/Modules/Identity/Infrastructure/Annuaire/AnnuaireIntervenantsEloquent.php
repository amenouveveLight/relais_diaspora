<?php

namespace App\Modules\Identity\Infrastructure\Annuaire;

use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Domain\StatutValidation;
use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use App\Modules\Requests\Domain\AnnuaireIntervenants;

final class AnnuaireIntervenantsEloquent implements AnnuaireIntervenants
{
    /** Vrai si l'utilisateur est un intervenant actif dont le profil est validé. */
    public function estValide(int $utilisateurId): bool
    {
        return ProfilIntervenant::query()
            ->where('utilisateur_id', $utilisateurId)
            ->where('statut_validation', StatutValidation::Valide->value)
            ->whereHas('utilisateur', fn ($requete) => $requete->where('statut', StatutUtilisateur::Actif->value))
            ->exists();
    }
}
