<?php

namespace App\Modules\Payment\Application;

use App\Modules\Payment\Application\Ports\PspClient;
use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;
use App\Modules\Payment\Domain\UtilisateurNonAutoriseException;
use App\Modules\Payment\Infrastructure\Models\Paiement;
use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Infrastructure\Models\Mission;
use App\Modules\Requests\Infrastructure\Models\Offre;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

final class InitierPaiement
{
    public function __construct(
        private readonly PspClient $pspClient,
    ) {}

    /**
     * @throws ModelNotFoundException
     * @throws TransitionPaiementInterdite
     */
    public function executer(int $missionId, int $clientId, string $cleIdempotence): Paiement
    {
        return DB::transaction(function () use ($missionId, $clientId, $cleIdempotence): Paiement {
            $mission = Mission::whereKey($missionId)->lockForUpdate()->firstOrFail();

            if ((int) $mission->client_id !== $clientId) {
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

            // Obtenir le montant depuis l'offre retenue
            $offre = Offre::whereKey($mission->offre_id)->firstOrFail();
            $montant = $offre->montant;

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
