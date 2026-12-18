<?php

namespace App\Modules\Moderation\Domain;

final class ResultatAnalyse
{
    public function __construct(
        public readonly DecisionModeration $decision,
        public readonly array $detections,
        public readonly int $score,
        public readonly string $texteNormalise,
    ) {}

    public static function autoriser(string $texteNormalise): self
    {
        return new self(
            DecisionModeration::Autoriser,
            [],
            0,
            $texteNormalise,
        );
    }

    public static function bloquer(string $texteNormalise, array $detections, int $score): self
    {
        return new self(
            DecisionModeration::MasquerEtAvertir,
            $detections,
            $score,
            $texteNormalise,
        );
    }

    public static function alerter(string $texteNormalise, array $detections, int $score): self
    {
        return new self(
            DecisionModeration::Alerter,
            $detections,
            $score,
            $texteNormalise,
        );
    }
}
