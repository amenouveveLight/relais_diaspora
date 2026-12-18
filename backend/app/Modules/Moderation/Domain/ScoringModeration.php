<?php

namespace App\Modules\Moderation\Domain;

final class ScoringModeration
{
    private const SCORES = [
        TypeDetection::Telephone->value => 100,
        TypeDetection::Email->value => 100,
        TypeDetection::ReseauSocial->value => 80,
        TypeDetection::ContactResponsable->value => 150,
        TypeDetection::Contournement->value => 120,
        TypeDetection::DemandeContact->value => 100,
    ];

    private const SEUIL_BLOCAGE = 80;

    private const SEUIL_ALERTE = 150;

    public static function calculerScore(array $detections): int
    {
        $score = 0;
        foreach ($detections as $type) {
            $score += self::SCORES[$type->value] ?? 0;
        }

        return $score;
    }

    public static function prendreDecision(int $score, array $detections): DecisionModeration
    {
        if (in_array(TypeDetection::ContactResponsable, $detections, true)) {
            return DecisionModeration::Alerter;
        }

        if ($score >= self::SEUIL_ALERTE) {
            return DecisionModeration::Alerter;
        }

        if ($score >= self::SEUIL_BLOCAGE) {
            return DecisionModeration::MasquerEtAvertir;
        }

        return DecisionModeration::Autoriser;
    }
}
