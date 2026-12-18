<?php

namespace Tests\Unit\Moderation;

use App\Modules\Moderation\Domain\ReglesDetection;
use App\Modules\Moderation\Domain\ScoringModeration;
use Tests\TestCase;

final class CorpusDetectionTest extends TestCase
{
    public function test_corpus_detections(): void
    {
        $cheminCorpus = base_path('corpus-detection.csv');
        if (! file_exists($cheminCorpus)) {
            $cheminCorpus = dirname(__DIR__, 4).'/docs/corpus-detection.csv';
        }
        $fichier = fopen($cheminCorpus, 'r');
        $this->assertNotFalse($fichier, "Impossible d'ouvrir le corpus de détection.");

        $entetes = fgetcsv($fichier);

        $vraisPositifs = 0;
        $fauxPositifs = 0;
        $vraisNegatifs = 0;
        $fauxNegatifs = 0;
        $total = 0;

        while (($ligne = fgetcsv($fichier)) !== false) {
            $texte = (string) $ligne[0];
            $attendu = (bool) $ligne[1];

            $detections = ReglesDetection::detecterToutes($texte);
            $score = ScoringModeration::calculerScore($detections);
            $decision = ScoringModeration::prendreDecision($score, $detections);
            $bloque = $decision->value !== 'AUTORISER';

            $total++;

            if ($attendu && $bloque) {
                $vraisPositifs++;
            } elseif (! $attendu && $bloque) {
                $fauxPositifs++;
                echo "FAUX POSITIF: \"{$texte}\"\n";
            } elseif (! $attendu && ! $bloque) {
                $vraisNegatifs++;
            } else {
                $fauxNegatifs++;
            }
        }

        fclose($fichier);

        $rappel = $vraisPositifs / ($vraisPositifs + $fauxNegatifs) * 100;
        $precision = $vraisPositifs / ($vraisPositifs + $fauxPositifs) * 100;

        echo "\n=== Résultats du corpus de détection ===\n";
        echo "Total: {$total}\n";
        echo "Vrais positifs: {$vraisPositifs}\n";
        echo "Faux positifs: {$fauxPositifs}\n";
        echo "Vrais négatifs: {$vraisNegatifs}\n";
        echo "Faux négatifs: {$fauxNegatifs}\n";
        echo 'Rappel: '.number_format($rappel, 2)."%\n";
        echo 'Précision: '.number_format($precision, 2)."%\n";

        if ($fauxNegatifs > 0) {
            $this->afficherFauxNegatifs();
        }

        $this->assertGreaterThanOrEqual(90, $rappel, 'Rappel doit être ≥ 90%');
        $this->assertGreaterThanOrEqual(85, $precision, 'Précision doit être ≥ 85%');
    }

    public function test_regles_sur_cas_inconnus_legitimes_et_contournements(): void
    {
        $legitimes = [
            'Budget maximum 25 000 FCFA pour le marché',
            'Montant total 100 000 XOF',
            'Livraison prévue le 15-12-2026 avant 18h',
            'Commande n° CMD-2026-99 pour 5 cartons de 12 bouteilles',
            'Frais de livraison 50 EUR',
        ];

        foreach ($legitimes as $texte) {
            $detections = ReglesDetection::detecterToutes($texte);
            $score = ScoringModeration::calculerScore($detections);
            $decision = ScoringModeration::prendreDecision($score, $detections);
            $this->assertSame('AUTORISER', $decision->value, "Faux positif sur message légitime: {$texte}");
        }

        $aBloquer = [
            '9O.l2.34.S6',
            'neuf-zero-un-deux-trois-quatre-cinq-six',
            'manager_contact',
            'mon_admin_phone',
            "Give me your manager's phone number please",
            'Passons en dehors de la plateforme pour payer moins',
        ];

        foreach ($aBloquer as $texte) {
            $detections = ReglesDetection::detecterToutes($texte);
            $score = ScoringModeration::calculerScore($detections);
            $decision = ScoringModeration::prendreDecision($score, $detections);
            $this->assertNotSame('AUTORISER', $decision->value, "Faux négatif sur message interdit: {$texte}");
        }
    }

    public function test_telephones_deguises_en_prix_quantite_date_ou_commande_en_un_message(): void
    {
        $deguises = [
            'prix' => [
                'Le total est 90123456 FCFA',
                'Montant de 90 12 34 56 FCFA',
                'Budget 90 123 456 FCFA',
            ],
            'quantite' => [
                'Livrer 90123456 kg',
                'Prendre 90 12 34 56 bouteilles',
            ],
            'date' => [
                'Date prévue: 90-12-3456',
                'Pour le 22/89/0123',
                'Livraison le 90.12.34.56',
            ],
            'commande' => [
                'Commande 90123456',
                'Commande n° 90 12 34 56',
                'Réf: 90-12-34-56',
            ],
        ];

        foreach ($deguises as $categorie => $exemples) {
            foreach ($exemples as $texte) {
                $detections = ReglesDetection::detecterToutes($texte);
                $score = ScoringModeration::calculerScore($detections);
                $decision = ScoringModeration::prendreDecision($score, $detections);
                $this->assertNotSame(
                    'AUTORISER',
                    $decision->value,
                    "Téléphone déguisé en {$categorie} non bloqué : {$texte}"
                );
            }
        }
    }

    private function afficherFauxNegatifs(): void
    {
        $cheminCorpus = base_path('corpus-detection.csv');
        if (! file_exists($cheminCorpus)) {
            $cheminCorpus = dirname(__DIR__, 4).'/docs/corpus-detection.csv';
        }
        $fichier = fopen($cheminCorpus, 'r');

        $entetes = fgetcsv($fichier);

        echo "\n=== Analyse des faux négatifs ===\n";

        while (($ligne = fgetcsv($fichier)) !== false) {
            $texte = (string) $ligne[0];
            $attendu = (bool) $ligne[1];

            $detections = ReglesDetection::detecterToutes($texte);
            $score = ScoringModeration::calculerScore($detections);
            $decision = ScoringModeration::prendreDecision($score, $detections);
            $bloque = $decision->value !== 'AUTORISER';

            if ($attendu && ! $bloque) {
                echo "NON DÉTECTÉ: \"{$texte}\"\n";
                echo '  Detections: '.implode(', ', array_map(fn ($d) => $d->value, $detections))."\n";
                echo "  Score: {$score}\n";
            }
        }

        fclose($fichier);
    }
}
