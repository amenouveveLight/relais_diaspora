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

final class AnalyserMessage
{
    public function __construct(
        private readonly AnalyseurTexteModeration $analyser,
        private readonly SuivreRecedive $suivreRecedive,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();
        abort_if($utilisateur?->statut === StatutUtilisateur::Restreint, 403, 'Votre compte est restreint.');

        $message = $request->input('message') ?? $request->input('texte') ?? '';

        if (! is_string($message) || trim($message) === '') {
            return $next($request);
        }

        $utilisateurId = (int) $utilisateur->getAuthIdentifier();
        $demandeParam = $request->route('demande');
        $contenuId = is_numeric($demandeParam) ? (int) $demandeParam : null;

        $resultat = $this->analyser->executer($message, $utilisateurId, 'MESSAGE', $contenuId);

        if ($resultat->decision !== DecisionModeration::Autoriser) {
            $this->suivreRecedive->executer($utilisateurId);

            $raison = $resultat->decision === DecisionModeration::Alerter
                ? 'Rappel de la politique : tout échange de contact ou contournement hors plateforme est interdit. Une alerte a été transmise à un responsable.'
                : 'Votre message contient des informations non autorisées (contact, numéro, etc.)';

            return new JsonResponse([
                'message' => $raison,
                'decision' => $resultat->decision->value,
                'detections' => $resultat->detections,
            ], 403);
        }

        return $next($request);
    }
}
