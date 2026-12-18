<?php

namespace App\Modules\Moderation\Application;

use App\Modules\Moderation\Domain\NormaliseurTexte;
use App\Modules\Moderation\Domain\ReglesDetection;
use Illuminate\Support\Facades\Redis;

final class DetecterNumeroEclate
{
    private const CLE_PREFIX = 'moderation:chiffres:';

    private const DELAI_MINUTES = 5;

    private const MAX_SEGMENTS = 12;

    public function detecter(int $utilisateurId, string $texte): bool
    {
        $chiffres = $this->extraireChiffres($texte);

        if (empty($chiffres)) {
            return false;
        }

        $cle = self::CLE_PREFIX.$utilisateurId;
        $chiffresPrecedents = $this->recupererChiffresPrecedents($cle);
        $avaitPrecedents = ! empty($chiffresPrecedents);

        foreach ($chiffres as $chiffre) {
            $chiffresPrecedents[] = [
                'chiffre' => $chiffre,
                'timestamp' => now()->timestamp,
            ];
        }

        $this->stockerChiffres($cle, $chiffresPrecedents);

        $tousChiffres = array_column($chiffresPrecedents, 'chiffre');
        $numero = implode('', $tousChiffres);

        if ($avaitPrecedents && $this->estNumeroValide($numero)) {
            $this->nettoyerChiffres($cle);

            return true;
        }

        return false;
    }

    private function extraireChiffres(string $texte): array
    {
        $texteNormalise = NormaliseurTexte::normaliserNumeroLeet(NormaliseurTexte::normaliser($texte));
        $texteSansLegitimes = ReglesDetection::masquerTexteLegitime($texteNormalise);

        preg_match_all('/\b\d{1,4}\b/', $texteSansLegitimes, $matches);

        return $matches[0] ?? [];
    }

    private function recupererChiffresPrecedents(string $cle): array
    {
        $donnees = Redis::get($cle);

        if (! $donnees) {
            return [];
        }

        $chiffres = json_decode($donnees, true);
        if (! is_array($chiffres)) {
            return [];
        }

        $now = now()->timestamp;
        $delai = self::DELAI_MINUTES * 60;

        return array_values(array_filter(
            $chiffres,
            fn ($item) => is_array($item) && isset($item['timestamp'], $item['chiffre']) && ($now - $item['timestamp']) < $delai
        ));
    }

    private function stockerChiffres(string $cle, array $chiffres): void
    {
        $chiffres = array_slice($chiffres, -self::MAX_SEGMENTS);
        Redis::setex($cle, self::DELAI_MINUTES * 60, json_encode($chiffres));
    }

    private function nettoyerChiffres(string $cle): void
    {
        Redis::del($cle);
    }

    private function estNumeroValide(string $numero): bool
    {
        $longueur = strlen($numero);

        if ($longueur < 8 || $longueur > 10) {
            return false;
        }

        if (! ctype_digit($numero)) {
            return false;
        }

        return true;
    }

    public function reinitialiser(int $utilisateurId): void
    {
        $cle = self::CLE_PREFIX.$utilisateurId;
        Redis::del($cle);
    }
}
