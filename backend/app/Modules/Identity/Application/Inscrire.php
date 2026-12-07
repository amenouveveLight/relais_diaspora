<?php

namespace App\Modules\Identity\Application;

use App\Modules\Identity\Domain\RegleInscription;
use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Domain\TypeIntervenant;
use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class Inscrire
{
    /**
     * @param  array<string, mixed>  $donnees  nom, pseudonyme, email, telephone, mot_de_passe
     */
    public function executer(array $donnees, Role $role, ?TypeIntervenant $type): Utilisateur
    {
        // Défense en profondeur : la validation HTTP filtre déjà, mais la règle vit ici aussi.
        if (! RegleInscription::rolePermis($role)) {
            throw new InvalidArgumentException("Le rôle {$role->value} ne peut pas être choisi à l'inscription.");
        }

        if ($role === Role::Intervenant && $type === null) {
            throw new InvalidArgumentException('Un intervenant doit préciser son type.');
        }

        return DB::transaction(function () use ($donnees, $role, $type): Utilisateur {
            $utilisateur = new Utilisateur($donnees);
            $utilisateur->politique_acceptee_le = now();
            $utilisateur->role = $role;
            $utilisateur->statut = StatutUtilisateur::Actif;
            $utilisateur->save();

            if ($role === Role::Intervenant) {
                ProfilIntervenant::create([
                    'utilisateur_id' => $utilisateur->id_utilisateur,
                    'type_intervenant' => $type,
                ]);
            }

            return $utilisateur;
        });
    }
}
