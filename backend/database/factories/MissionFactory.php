<?php

namespace Database\Factories;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Database\Eloquent\Factories\Factory;

final class MissionFactory extends Factory
{
    protected $model = Mission::class;

    public function definition(): array
    {
        return [
            'demande_id' => DemandeFactory::new(),
            'offre_id' => null,
            'client_id' => Utilisateur::factory(),
            'intervenant_id' => Utilisateur::factory(),
            'statut' => StatutMission::Attribuee,
            'code_remise_hash' => null,
            'code_remise_consomme_le' => null,
            'date_modification' => null,
            'date_debut' => null,
            'date_cloture' => null,
        ];
    }

    public function avecOffre(): self
    {
        return $this->afterCreating(function (Mission $mission) {
            if ($mission->offre_id === null) {
                $offre = OffreFactory::new()->create([
                    'demande_id' => $mission->demande_id,
                    'intervenant_id' => $mission->intervenant_id,
                    'montant' => 10000,
                    'statut' => StatutOffre::Retenue,
                ]);
                $mission->offre_id = $offre->id_offre;
                $mission->save();
            }
        });
    }
}
