<?php

namespace App\Modules\Payment\Infrastructure\Database\Factories;

use App\Modules\Payment\Infrastructure\Models\Ecriture;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use Illuminate\Database\Eloquent\Factories\Factory;

final class EcritureFactory extends Factory
{
    protected $model = Ecriture::class;

    public function definition(): array
    {
        return [
            'paiement_id' => Paiement::factory(),
            'type' => fake()->randomElement(['BLOCAGE', 'DEBLOCAGE', 'VERSEMENT', 'REMBOURSEMENT']),
            'montant_fcfa' => fake()->numberBetween(5000, 50000),
            'description' => fake()->sentence(),
            'cree_le' => now(),
        ];
    }

    public function blocage(): self
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'BLOCAGE',
        ]);
    }

    public function versement(): self
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'VERSEMENT',
        ]);
    }
}
