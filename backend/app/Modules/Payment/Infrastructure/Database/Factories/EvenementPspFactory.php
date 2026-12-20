<?php

namespace App\Modules\Payment\Infrastructure\Database\Factories;

use App\Modules\Payment\Infrastructure\Models\EvenementPsp;
use Illuminate\Database\Eloquent\Factories\Factory;

final class EvenementPspFactory extends Factory
{
    protected $model = EvenementPsp::class;

    public function definition(): array
    {
        return [
            'event_id' => fake()->uuid(),
            'type_evenement' => fake()->randomElement(['payment.success', 'payment.failed', 'refund.success']),
            'payload' => [
                'amount' => fake()->numberBetween(5000, 50000),
                'currency' => 'XOF',
                'status' => 'success',
            ],
            'recu_le' => now(),
        ];
    }
}
