<?php

namespace App\Modules\Identity\Domain;

interface GestionUtilisateurModeration
{
    public function restreindre(int $utilisateurId): void;

    public function reactiver(int $utilisateurId): void;

    /**
     * @param  list<int>  $utilisateurIds
     * @return array<int, string|null>
     */
    public function pseudonymes(array $utilisateurIds): array;
}
