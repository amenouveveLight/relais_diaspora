<?php

namespace App\Modules\Identity\Infrastructure\Services;

use App\Modules\Identity\Domain\LecteurUtilisateur;
use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;

final class LecteurUtilisateurEloquent implements LecteurUtilisateur
{
    public function pseudonymeDe(int $utilisateurId): string
    {
        return Utilisateur::query()->findOrFail($utilisateurId)->pseudonyme;
    }

    public function profilIntervenantIdDe(int $utilisateurId): ?int
    {
        $profilId = ProfilIntervenant::query()
            ->where('utilisateur_id', $utilisateurId)
            ->value('id_profil');

        return $profilId === null ? null : (int) $profilId;
    }

    public function proprietaireProfilIntervenant(int $profilId): ?int
    {
        $utilisateurId = ProfilIntervenant::query()
            ->whereKey($profilId)
            ->value('utilisateur_id');

        return $utilisateurId === null ? null : (int) $utilisateurId;
    }
}
