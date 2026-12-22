<?php

namespace App\Modules\Requests\Application;

use Agence104\LiveKit\AccessToken;
use Agence104\LiveKit\AccessTokenOptions;
use Agence104\LiveKit\VideoGrant;
use App\Modules\Identity\Domain\LecteurUtilisateur;
use App\Modules\Requests\Domain\ActeurMissionNonAutorise;
use App\Modules\Requests\Domain\TransitionMissionInvalide;
use App\Modules\Requests\Infrastructure\Models\Mission;
use Illuminate\Support\Facades\Config;

final readonly class GenererJetonAppel
{
    public function __construct(
        private LecteurUtilisateur $lecteurUtilisateur,
    ) {}

    /**
     * @return array{token: string, room: string, identity: string}
     *
     * @throws ActeurMissionNonAutorise
     * @throws TransitionMissionInvalide
     */
    public function executer(int $missionId, int $utilisateurId): array
    {
        $mission = Mission::findOrFail($missionId);

        // Vérifier que l'utilisateur est participant (client ou intervenant)
        $estParticipant = (int) $mission->client_id === $utilisateurId
            || (int) $mission->intervenant_id === $utilisateurId;

        if (! $estParticipant) {
            throw new ActeurMissionNonAutorise('Vous n\'êtes pas participant de cette mission.');
        }

        // Refuser si mission annulée ou clôturée
        if ($mission->statut->value === 'ANNULEE' || $mission->statut->value === 'CONFIRMEE') {
            throw new TransitionMissionInvalide('Cette mission est terminée.');
        }

        // Clés LiveKit depuis la config (jamais versionnées)
        $livekitKeys = Config::get('services.livekit');
        $apiKey = $livekitKeys['api_key'] ?? throw new \RuntimeException('LIVEKIT_API_KEY non configuré');
        $apiSecret = $livekitKeys['api_secret'] ?? throw new \RuntimeException('LIVEKIT_API_SECRET non configuré');

        // Room liée à la mission
        $roomName = "mission-{$missionId}";

        // Identité = pseudonyme uniquement
        $identity = $this->lecteurUtilisateur->pseudonymeDe($utilisateurId);

        // Grants : audio uniquement, pas d'enregistrement
        $grants = new VideoGrant([
            'roomJoin' => true,
            'room' => $roomName,
            'canPublish' => true,
            'canSubscribe' => true,
            'canPublishData' => false,
        ]);

        // Jeton de courte durée (5 minutes)
        $accessToken = new AccessToken(apiKey: $apiKey, apiSecret: $apiSecret);
        $accessToken->init(new AccessTokenOptions([
            'identity' => $identity,
            'ttl' => 300,
        ]))->setGrant($grants);

        return [
            'token' => $accessToken->toJwt(),
            'room' => $roomName,
            'identity' => $identity,
        ];
    }
}
