<?php

namespace App\Modules\Identity\Domain;

interface LecteurUtilisateur
{
    public function pseudonymeDe(int $utilisateurId): string;

    public function profilIntervenantIdDe(int $utilisateurId): ?int;

    public function proprietaireProfilIntervenant(int $profilId): ?int;
}
