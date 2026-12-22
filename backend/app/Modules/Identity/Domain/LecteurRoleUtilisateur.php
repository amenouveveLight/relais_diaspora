<?php

namespace App\Modules\Identity\Domain;

interface LecteurRoleUtilisateur
{
    public function roleDe(int $utilisateurId): ?Role;
}
