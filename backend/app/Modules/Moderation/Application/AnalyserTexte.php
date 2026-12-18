<?php

namespace App\Modules\Moderation\Application;

use App\Modules\Moderation\Domain\AnalyseurTexteModeration;
use App\Modules\Moderation\Domain\NormaliseurTexte;
use App\Modules\Moderation\Domain\ReglesDetection;
use App\Modules\Moderation\Domain\ResultatAnalyse;
use App\Modules\Moderation\Domain\ScoringModeration;
use App\Modules\Moderation\Domain\TypeDetection;
use App\Modules\Moderation\Infrastructure\Models\Detection;

final class AnalyserTexte implements AnalyseurTexteModeration
{
    public function __construct(
        private readonly DetecterNumeroEclate $detecteurNumeroEclate,
    ) {}

    public function executer(
        string $texte,
        int $utilisateurId,
        string $typeContenu,
        ?int $contenuId = null
    ): ResultatAnalyse {
        $texteNormalise = NormaliseurTexte::normaliser($texte);
        $detections = ReglesDetection::detecterToutes($texte);

        if ($typeContenu === 'MESSAGE'
            && ! in_array(TypeDetection::Telephone, $detections, true)
            && $this->detecteurNumeroEclate->detecter($utilisateurId, $texte)) {
            $detections[] = TypeDetection::Telephone;
            $detections[] = TypeDetection::Contournement;
        }

        $detections = array_values(array_unique($detections, SORT_REGULAR));

        if (empty($detections)) {
            return ResultatAnalyse::autoriser($texteNormalise);
        }

        $score = ScoringModeration::calculerScore($detections);
        $decision = ScoringModeration::prendreDecision($score, $detections);

        $this->journaliserDetection(
            $utilisateurId,
            $typeContenu,
            $contenuId,
            $detections,
            $score,
            $texte,
            $texteNormalise,
            $decision,
        );

        if ($decision->value === 'MASQUER_ET_AVERTIR') {
            return ResultatAnalyse::bloquer($texteNormalise, $detections, $score);
        }

        if ($decision->value === 'ALERTER') {
            return ResultatAnalyse::alerter($texteNormalise, $detections, $score);
        }

        return ResultatAnalyse::autoriser($texteNormalise);
    }

    private function journaliserDetection(
        int $utilisateurId,
        string $typeContenu,
        ?int $contenuId,
        array $detections,
        int $score,
        string $texteOriginal,
        string $texteNormalise,
        object $decision,
    ): void {
        Detection::create([
            'utilisateur_id' => $utilisateurId,
            'type_contenu' => $typeContenu,
            'contenu_id' => $contenuId,
            'type_detection' => $detections[0]?->value ?? null,
            'score' => $score,
            'texte_original' => $texteOriginal,
            'texte_normalise' => $texteNormalise,
            'detections' => array_map(fn ($d) => $d->value, $detections),
            'decision' => $decision->value,
        ]);
    }
}
