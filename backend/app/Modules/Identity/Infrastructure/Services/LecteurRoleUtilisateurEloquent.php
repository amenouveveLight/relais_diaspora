<?php

namespace App\Modules\Identity\Infrastructure\Services;

use App\Modules\Identity\Domain\LecteurRoleUtilisateur;
use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;

final class LecteurRoleUtilisateurEloquent implements LecteurRoleUtilisateur
{
    public function roleDe(int $utilisateurId): ?Role
    {
        return Utilisateur::query()->find($utilisateurId)?->role;
    }
}
