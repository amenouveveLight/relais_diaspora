<?php

namespace Tests\Helpers;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Payment\Application\InitierPaiement;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Domain\StatutOffre;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Database\Factories\DemandeFactory;
use Database\Factories\MissionFactory;
use Database\Factories\OffreFactory;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * @mixin TestCase
 */
trait PaymentTestHelper
{
    protected ?InitierPaiement $initierPaiement = null;

    protected function creerMissionAvecPaiement(?string $referencePrefix = null): Mission
    {
        $client = Utilisateur::factory()->create();
        $intervenant = Utilisateur::factory()->create();

        $demande = DemandeFactory::new()->create([
            'demandeur_id' => $client->id_utilisateur,
        ]);

        $offre = OffreFactory::new()->create([
            'demande_id' => $demande->id_demande,
            'intervenant_id' => $intervenant->id_utilisateur,
            'montant' => 10000,
            'statut' => StatutOffre::Retenue,
        ]);

        /** @var Mission $mission */
        $mission = MissionFactory::new()->createOne([
            'demande_id' => $demande->id_demande,
            'offre_id' => $offre->id_offre,
            'client_id' => $client->id_utilisateur,
            'intervenant_id' => $intervenant->id_utilisateur,
            'statut' => StatutMission::Attribuee,
        ]);

        $cleIdempotence = $referencePrefix
            ? $referencePrefix.'-'.fake()->uuid()
            : Str::uuid()->toString();

        $this->initierPaiement ??= app(InitierPaiement::class);
        $this->initierPaiement->executer(
            $mission->id_mission,
            $client->id_utilisateur,
            $cleIdempotence
        );

        $paiement = Paiement::where('mission_id', $mission->id_mission)->first();
        $mission->setRelation('paiement', $paiement);

        return $mission;
    }
}
