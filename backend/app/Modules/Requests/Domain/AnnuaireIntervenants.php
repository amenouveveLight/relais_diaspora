<?php

namespace App\Modules\Requests\Domain;

interface AnnuaireIntervenants
{
    /** Vrai si l'utilisateur est un intervenant actif dont le profil est validé. */
    public function estValide(int $utilisateurId): bool;
}
