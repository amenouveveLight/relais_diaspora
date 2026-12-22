<?php

namespace Database\Factories;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\TypeDemande;
use App\Modules\Requests\Infrastructure\Models\Demande;
use Illuminate\Database\Eloquent\Factories\Factory;

final class DemandeFactory extends Factory
{
    protected $model = Demande::class;

    public function definition(): array
    {
        return [
            'demandeur_id' => Utilisateur::factory(),
            'type' => TypeDemande::Course,
            'titre' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'lieu' => fake()->city(),
            'budget_max' => fake()->numberBetween(10000, 100000),
            'delai_souhaite' => fake()->dateTimeBetween('+1 day', '+7 days'),
            'details' => null,
            'adresse_precise' => fake()->address(),
            'statut' => StatutDemande::Publiee,
        ];
    }
}
