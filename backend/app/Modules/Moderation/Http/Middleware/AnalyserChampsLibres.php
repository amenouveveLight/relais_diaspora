<?php

namespace App\Modules\Moderation\Http\Middleware;

use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Moderation\Application\SuivreRecedive;
use App\Modules\Moderation\Domain\AnalyseurTexteModeration;
use App\Modules\Moderation\Domain\DecisionModeration;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AnalyserChampsLibres
{
    public function __construct(
        private readonly AnalyseurTexteModeration $analyser,
        private readonly SuivreRecedive $suivreRecedive,
    ) {}

    public function handle(Request $request, Closure $next, string ...$champs): Response
    {
        $utilisateur = $request->user();
        abort_if($utilisateur?->statut === StatutUtilisateur::Restreint, 403, 'Votre compte est restreint.');

        foreach ($champs as $champ) {
            $texte = $request->input($champ);

            if (! is_string($texte) || trim($texte) === '') {
                continue;
            }

            $utilisateurId = (int) $utilisateur->getAuthIdentifier();
            $contenuId = $this->extraireContenuId($request);
            $typeContenu = $this->determinerTypeContenu($request);

            $resultat = $this->analyser->executer($texte, $utilisateurId, $typeContenu, $contenuId);

            if ($resultat->decision !== DecisionModeration::Autoriser) {
                $this->suivreRecedive->executer($utilisateurId);

                $raison = $resultat->decision === DecisionModeration::Alerter
                    ? 'Rappel de la politique : tout échange de contact ou contournement hors plateforme est interdit. Une alerte a été transmise à un responsable.'
                    : 'Votre message contient des informations non autorisées (contact, numéro, etc.)';

                return new JsonResponse([
                    'message' => $raison,
                    'decision' => $resultat->decision->value,
                    'detections' => $resultat->detections,
                    'champ' => $champ,
                ], 403);
            }

            $request->merge([$champ => $resultat->texteNormalise]);
        }

        return $next($request);
    }

    private function extraireContenuId(Request $request): ?int
    {
        $route = $request->route();
        if (! $route) {
            return null;
        }

        $params = array_keys($route->parameters);
        foreach ($params as $param) {
            if (is_numeric($route->parameter($param))) {
                return (int) $route->parameter($param);
            }
        }

        return null;
    }

    private function determinerTypeContenu(Request $request): string
    {
        $path = $request->path();

        if (str_contains($path, 'demandes')) {
            return 'DEMANDE';
        }

        if (str_contains($path, 'offres')) {
            return 'OFFRE';
        }

        if (str_contains($path, 'etapes')) {
            return 'ETAPE';
        }

        return 'AUTRE';
    }
}
