<?php

namespace App\Modules\Moderation\Domain;

final class NormaliseurTexte
{
    private const LEETSPEAK_MAP = [
        '0' => 'o', '1' => 'i', '2' => 'z', '3' => 'e', '4' => 'a',
        '5' => 's', '6' => 'g', '7' => 't', '8' => 'b', '9' => 'g',
        '@' => 'a', '$' => 's', '&' => 'e', '+' => 't', '|' => 'i',
    ];

    private const CHIFFRES_EN_LETTRES = [
        'zero' => '0', 'oh' => '0',
        'un' => '1', 'une' => '1', 'one' => '1',
        'deux' => '2', 'two' => '2',
        'trois' => '3', 'three' => '3',
        'quatre' => '4', 'four' => '4',
        'cinq' => '5', 'five' => '5',
        'six' => '6',
        'sept' => '7', 'seven' => '7',
        'huit' => '8', 'eight' => '8',
        'neuf' => '9', 'nine' => '9',
    ];

    public static function normaliser(string $texte): string
    {
        $texte = mb_strtolower($texte);
        $texte = self::retirerAccents($texte);
        $texte = self::normaliserEspaces($texte);
        $texte = self::convertirChiffresEnLettres($texte);

        return $texte;
    }

    public static function normaliserLeetspeak(string $texte): string
    {
        return preg_replace_callback(
            '/(?<![\pL\pN])[\pL\pN@$&+|]+(?![\pL\pN])/u',
            static function (array $correspondance): string {
                $mot = $correspondance[0];

                if (! preg_match('/[a-z]/i', $mot)) {
                    return $mot;
                }

                if (! preg_match('/\d|[@$&+|]/', $mot)) {
                    return $mot;
                }

                return strtr(mb_strtolower($mot), self::LEETSPEAK_MAP);
            },
            $texte
        ) ?? $texte;
    }

    public static function normaliserNumeroLeet(string $texte): string
    {
        return preg_replace_callback(
            '/(?<![\pL\pN])\+?[0-9oOil|sbz][0-9oOil|sbz .-]{6,}[0-9oOil|sbz](?![\pL\pN])/iu',
            static function (array $correspondance): string {
                $candidat = preg_replace('/[+ .-]/', '', mb_strtolower($correspondance[0]));
                if (! preg_match('/[oil|sbz]/i', $candidat ?? '')) {
                    return $correspondance[0];
                }

                $numero = strtr($candidat ?? '', [
                    'o' => '0',
                    'i' => '1',
                    'l' => '1',
                    '|' => '1',
                    's' => '5',
                    'b' => '8',
                    'z' => '2',
                ]);

                return ctype_digit($numero) && strlen($numero) >= 8 && strlen($numero) <= 13
                    ? $numero
                    : $correspondance[0];
            },
            $texte
        ) ?? $texte;
    }

    private static function retirerAccents(string $texte): string
    {
        $accents = [
            'à' => 'a', 'â' => 'a', 'ä' => 'a',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i',
            'ô' => 'o', 'ö' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'ÿ' => 'y', 'ñ' => 'n', 'ç' => 'c',
            'œ' => 'oe', 'æ' => 'ae',
        ];

        return strtr($texte, $accents);
    }

    private static function normaliserEspaces(string $texte): string
    {
        $texte = preg_replace('/\s+/', ' ', $texte);
        $texte = trim($texte);

        return $texte;
    }

    private static function convertirLeetspeak(string $texte): string
    {
        return strtr($texte, self::LEETSPEAK_MAP);
    }

    private static function convertirChiffresEnLettres(string $texte): string
    {
        $mots = implode('|', array_map(
            static fn (string $mot): string => preg_quote($mot, '/'),
            array_keys(self::CHIFFRES_EN_LETTRES)
        ));

        return preg_replace_callback(
            '/(?<![a-z])(?:'.$mots.')(?:[\s.,-]+(?:'.$mots.'))*(?![a-z])/u',
            static function (array $correspondance): string {
                $chiffres = preg_split('/[\s.,-]+/', trim($correspondance[0])) ?: [];

                return implode('', array_map(
                    static fn (string $mot): string => self::CHIFFRES_EN_LETTRES[$mot] ?? $mot,
                    $chiffres
                ));
            },
            $texte
        ) ?? $texte;
    }
}
