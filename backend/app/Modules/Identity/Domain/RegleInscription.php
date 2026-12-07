<?php

namespace App\Modules\Identity\Domain;

final class RegleInscription
{
    /** Seuls ces rôles se choisissent à l'inscription : les autres sont attribués par un administrateur. */
    public static function rolePermis(Role $role): bool
    {
        return $role === Role::Client || $role === Role::Intervenant;
    }
}
