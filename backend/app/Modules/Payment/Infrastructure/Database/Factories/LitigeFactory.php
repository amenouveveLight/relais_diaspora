<?php

namespace App\Modules\Payment\Infrastructure\Database\Factories;

use App\Modules\Payment\Infrastructure\Models\Litige;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use Illuminate\Database\Eloquent\Factories\Factory;

final class LitigeFactory extends Factory
{
    protected $model = Litige::class;

    public function definition(): array
    {
        return [
            'paiement_id' => Paiement::factory(),
            'statut' => 'OUVERT',
            'motif' => fake()->sentence(),
            'decide_par' => null,
            'ouvert_le' => now(),
            'decide_le' => null,
        ];
    }

    public function resolu(): self
    {
        return $this->state(fn (array $attributes) => [
            'statut' => 'RESOLU',
            'decide_le' => now(),
        ]);
    }
}
