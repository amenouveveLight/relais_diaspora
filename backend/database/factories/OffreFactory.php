<?php

namespace Database\Factories;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Database\Eloquent\Factories\Factory;

final class OffreFactory extends Factory
{
    protected $model = Offre::class;

    public function definition(): array
    {
        return [
            'demande_id' => \Database\Factories\DemandeFactory::new(),
            'intervenant_id' => Utilisateur::factory(),
            'proposition' => fake()->sentence(),
            'montant' => fake()->numberBetween(5000, 50000),
            'delai_jours' => fake()->numberBetween(1, 7),
            'statut' => StatutOffre::EnAttente,
        ];
    }

    public function retenue(): self
    {
        return $this->state(fn (array $attributes) => [
            'statut' => StatutOffre::Retenue,
        ]);
    }
}
