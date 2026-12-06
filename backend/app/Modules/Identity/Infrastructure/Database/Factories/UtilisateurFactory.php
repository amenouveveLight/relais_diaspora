<?php

namespace App\Modules\Identity\Infrastructure\Database\Factories;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Utilisateur> */
class UtilisateurFactory extends Factory
{
    protected $model = Utilisateur::class;

    public function definition(): array
    {
        return [
            'nom' => fake()->name(),
            'pseudonyme' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'telephone' => '+228'.fake()->numerify('9#######'),
            'mot_de_passe' => 'password',
            'role' => Role::Client,
            'statut' => StatutUtilisateur::Actif,
            'politique_acceptee_le' => now(),
        ];
    }

    public function role(Role $role): static
    {
        return $this->state(['role' => $role]);
    }
}
