<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Application\Ports\PspClient;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Domain\UtilisateurNonAutoriseException;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\LecteurMission;
use App\Modules\Requests\Domain\StatutMission;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class InitierPaiement
{
    public function __construct(
        private readonly PspClient $pspClient,
        private readonly LecteurMission $lecteurMission,
    ) {}

    /**
     * @throws ModelNotFoundException
     * @throws TransitionPaiementInterdite
     */
    public function executer(int $missionId, int $clientId, string $cleIdempotence): Paiement
    {
        return DB::transaction(function () use ($missionId, $clientId, $cleIdempotence): Paiement {
            $mission = $this->lecteurMission->lire($missionId, verrouiller: true);

            if ($mission === null) {
                throw new ModelNotFoundException;
            }

            if ($mission->clientId !== $clientId) {
                throw new UtilisateurNonAutoriseException('Cette mission ne vous appartient pas');
            }

            if ($mission->statut !== StatutMission::Attribuee) {
                throw new TransitionPaiementInterdite('Seule une mission ATTRIBUEE peut être payée');
            }

            // Vérifier idempotence
            $paiementExistant = Paiement::where('cle_idempotence', $cleIdempotence)->first();
            if ($paiementExistant) {
                return $paiementExistant;
            }

            $montant = $mission->montantOffre;

            // Créer le paiement
            $paiement = Paiement::query()->create([
                'mission_id' => $missionId,
                'client_id' => $clientId,
                'statut' => StatutPaiement::Initie,
                'montant_fcfa' => $montant,
                'cle_idempotence' => $cleIdempotence,
            ]);

            // Appeler le PSP
            $pspResponse = $this->pspClient->initialiserPaiement($montant, $cleIdempotence);

            // Transition vers ATTENTE_FONDS
            $paiement->statut->verifierTransition(StatutPaiement::AttenteFonds);
            $paiement->statut = StatutPaiement::AttenteFonds;
            $paiement->psp_transaction_id = $pspResponse['psp_transaction_id'];
            $paiement->save();

            return $paiement;
        });
    }
}
