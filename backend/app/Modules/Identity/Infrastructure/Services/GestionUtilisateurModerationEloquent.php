<?php

namespace App\Modules\Identity\Infrastructure\Services;

use App\Modules\Identity\Domain\GestionUtilisateurModeration;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;

final class GestionUtilisateurModerationEloquent implements GestionUtilisateurModeration
{
    public function restreindre(int $utilisateurId): void
    {
        Utilisateur::query()
            ->whereKey($utilisateurId)
            ->update(['statut' => StatutUtilisateur::Restreint->value]);
    }

    public function reactiver(int $utilisateurId): void
    {
        Utilisateur::query()
            ->whereKey($utilisateurId)
            ->update(['statut' => StatutUtilisateur::Actif->value]);
    }

    public function pseudonymes(array $utilisateurIds): array
    {
        $utilisateurIds = array_values(array_unique($utilisateurIds));
        if ($utilisateurIds === []) {
            return [];
        }

        $pseudonymesTrouves = Utilisateur::query()
            ->whereIn('id_utilisateur', $utilisateurIds)
            ->pluck('pseudonyme', 'id_utilisateur')
            ->all();

        $pseudonymes = [];
        foreach ($utilisateurIds as $utilisateurId) {
            $pseudonymes[$utilisateurId] = $pseudonymesTrouves[$utilisateurId] ?? null;
        }

        return $pseudonymes;
    }
}
