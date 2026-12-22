<?php

namespace Database\Factories;

use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Database\Eloquent\Factories\Factory;

final class PaiementFactory extends Factory
{
    protected $model = Paiement::class;

    public function definition(): array
    {
        return [
            'mission_id' => Mission::factory()->avecOffre(),
            'client_id' => fn (array $attributes): int => (int) Mission::query()
                ->whereKey($attributes['mission_id'])
                ->value('client_id'),
            'statut' => StatutPaiement::Initie,
            'montant_fcfa' => fake()->numberBetween(5000, 50000),
            'cle_idempotence' => fake()->uuid(),
            'psp_transaction_id' => fake()->uuid(),
            'initie_le' => now(),
            'versement_envoye_le' => null,
            'cloture_le' => null,
        ];
    }

    public function sequestre(): self
    {
        return $this->state(fn (array $attributes) => [
            'statut' => StatutPaiement::Sequestre,
            'versement_envoye_le' => now(),
        ]);
    }

    public function cloture(): self
    {
        return $this->state(fn (array $attributes) => [
            'statut' => StatutPaiement::Cloture,
            'versement_envoye_le' => now()->subMinutes(5),
            'cloture_le' => now(),
        ]);
    }
}
