<?php

namespace App\Modules\Moderation\Domain;

final class ReglesDetection
{
    /**
     * @return list<TypeDetection>
     */
    public static function detecterToutes(string $texte): array
    {
        $variantes = [
            NormaliseurTexte::normaliser($texte),
            NormaliseurTexte::normaliserLeetspeak(NormaliseurTexte::normaliser($texte)),
            NormaliseurTexte::normaliserNumeroLeet($texte),
        ];
        $detections = [];

        foreach ($variantes as $variante) {
            if (self::detecterTelephone($variante)) {
                $detections[TypeDetection::Telephone->value] = TypeDetection::Telephone;
            }

            if (self::detecterEmail($variante)) {
                $detections[TypeDetection::Email->value] = TypeDetection::Email;
            }

            if (self::detecterReseauxSociaux($variante)) {
                $detections[TypeDetection::ReseauSocial->value] = TypeDetection::ReseauSocial;
            }

            if (self::detecterContactResponsable($variante)) {
                $detections[TypeDetection::ContactResponsable->value] = TypeDetection::ContactResponsable;
            }

            if (self::detecterContournement($variante)) {
                $detections[TypeDetection::Contournement->value] = TypeDetection::Contournement;
            }

            if (self::detecterDemandeContact($variante)) {
                $detections[TypeDetection::DemandeContact->value] = TypeDetection::DemandeContact;
            }
        }

        return array_values($detections);
    }

    public static function detecterTelephone(string $texte): bool
    {
        $texte = self::masquerNombresLegitimes($texte);

        if (preg_match('/\b(?:telephone|tel|phone|numero|number)\b.{0,25}\b\d{2,}\b/i', $texte)) {
            return true;
        }

        if (preg_match('/(?<![\pL\pN])\d{8,13}(?![\pL\pN])/u', $texte)) {
            return true;
        }

        if (! preg_match_all(
            '/(?<![\pL\pN])(?:\+|00)?(?:\d{1,4}[\/\s.-]+){2,5}\d{1,4}(?![\pL\pN])/u',
            $texte,
            $groupes
        )) {
            return false;
        }

        foreach ($groupes[0] as $groupe) {
            $chiffres = preg_replace('/\D/', '', $groupe);

            if ($chiffres !== null && strlen($chiffres) >= 8 && strlen($chiffres) <= 13) {
                return true;
            }
        }

        return false;
    }

    public static function detecterEmail(string $texte): bool
    {
        $patterns = [
            '/[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}/i',
            '/\b[a-z0-9._%+\-]+\s+(?:at|arobase)\s+[a-z0-9.\-]+\s+(?:point|dot)\s+[a-z]{2,}\b/i',
            '/\b[a-z0-9._%+\-]+(?:@| arrobase )(?:gmail|yahoo|hotmail|outlook)(?:\.com| point com)\b/i',
        ];

        return self::correspondAUnPattern($texte, $patterns);
    }

    public static function detecterReseauxSociaux(string $texte): bool
    {
        $patterns = [
            '/(?<![\pL\pN])@[\w]{3,20}\b/u',
            '/\b(?:whatsapp|facebook|instagram|insta|telegram|snapchat|snap|messenger|signal|viber|twitter|linkedin)\b/i',
            '/\b(?:fb|tg|snap)\b/i',
            '/\b(?:mon|ma|mes|my)\s+(?:compte\s+)?(?:whatsapp|facebook|instagram|insta|telegram|snapchat|snap|messenger|signal|viber|twitter|linkedin|fb|tg)\b/i',
            '/\b(?:ajoute|ajoutez|add|follow|suis|contacte|appelle|appeler|call|message|ecris|write)\b.{0,30}\b(?:whatsapp|facebook|instagram|insta|telegram|snapchat|snap|messenger|signal|viber|twitter|linkedin|fb|tg)\b/i',
        ];

        return self::correspondAUnPattern($texte, $patterns);
    }

    public static function detecterContactResponsable(string $texte): bool
    {
        $patterns = [
            '/(?<![a-z0-9])(?:contact|donne|envoye|envoie|besoin|parler|coordonnees|need|get|give|send|want)(?![a-z0-9]).{0,40}(?<![a-z0-9])(?:responsable|manager|admin(?:istrateur)?|direction|support|gerant)(?![a-z0-9])/i',
            '/(?<![a-z0-9])(?:give|get|send|need|want)\s+(?:me\s+)?(?:your\s+|the\s+)?manager\S*.{0,20}(?<![a-z0-9])(?:contact|email|phone|number)(?![a-z0-9])/i',
            '/(?<![a-z0-9])(?:manager|admin(?:istrateur)?|support|responsable|gerant)[a-z\'’]*[\s._-]+(?:du\s+|de\s+l[a\']\s*|le\s+|the\s+|your\s+)?(?:contact|coordonnees|email|mail|phone|telephone|tel|numero|number)(?![a-z0-9])/i',
            '/(?<![a-z0-9])(?:contact|contacter|call|appeler)\s+(?:the|your|le|la|mon|votre)?\s*(?:manager|responsable|gerant|support|admin(?:istrateur)?)(?![a-z0-9])/i',
        ];

        return self::correspondAUnPattern($texte, $patterns);
    }

    public static function detecterContournement(string $texte): bool
    {
        $patterns = [
            '/(?<![a-z0-9])(?:hors|en\s+dehors)\s+(?:de\s+)?(?:la\s+|l[\'’]?\s*)?(?:appli|application|plateforme|app)(?![a-z0-9])/i',
            '/\b(?:continue|continuons|continuer|discuter|parler|passer|poursuivre)\b.{0,35}\b(?:hors|ailleurs|en\s+dehors|outside|elsewhere)\b/i',
            '/\b(?:on|nous)\s+(?:continue|continuons|se\s+voit|parle|discute)\b.{0,25}\b(?:hors|ailleurs|autrement|outside|elsewhere)\b/i',
            '/\b(?:autre|different|another)\s+(?:moyen|canal|mode|channel|way|medium)\b.{0,20}\b(?:communication|communiquer|contact|to\s+talk)?\b/i',
            '/\b(?:change\s+medium|continue\s+outside\s+(?:the\s+)?(?:app|application|platform)|continue\s+on\s+(?:whatsapp|telegram))\b/i',
            '/\b(?:se\s+voir|on\s+se\s+voit|meet)\b.{0,20}\b(?:ailleurs|somewhere\s+else|outside)\b/i',
        ];

        return self::correspondAUnPattern($texte, $patterns);
    }

    public static function detecterDemandeContact(string $texte): bool
    {
        $patterns = [
            '/\b(?:donne|envoye|envoie|partage|send|give|share)\s+(?:moi|me\s+)?(?:ton|ta|tes|votre|your|the)?\s*(?:contact|numero|telephone|tel|phone|number|email|mail|courriel)\b/i',
            '/\b(?:numero|number)\s+(?:de\s+)?(?:telephone|tel|phone)\b/i',
            '/\b(?:appelle|appeler|call|contacte|contact|ecris|write|email|mail)\s+(?:moi|me)\b/i',
            '/\b(?:ecris|écris|write)\s+(?:moi|me)\s+(?:sur|at|on)\s+(?:email|mail|courriel)\b/i',
            '/\b(?:contact|numero|telephone|phone|email|mail)\s+(?:de\s+)?(?:support|admin|manager|responsable)\b/i',
            '/\b(?:ecris|écris|write)\s+(?:moi|me)\s+(?:sur|at|on)\s+\w+\b/i',
        ];

        return self::correspondAUnPattern($texte, $patterns);
    }

    /**
     * Conservé pour les anciens appelants ; ne doit pas servir à autoriser un message entier.
     */
    public static function autoriserLegitime(string $texte): bool
    {
        return self::masquerNombresLegitimes($texte) !== $texte;
    }

    /**
     * @param  list<string>  $patterns
     */
    private static function correspondAUnPattern(string $texte, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $texte) === 1) {
                return true;
            }
        }

        return false;
    }

    public static function masquerTexteLegitime(string $texte): string
    {
        return self::masquerNombresLegitimes($texte);
    }

    private static function masquerNombresLegitimes(string $texte): string
    {
        $patterns = [
            // Dates calendaires valides uniquement : les fausses dates (ex. 90-12-3456) restent détectées.
            '/\b(?:19|20)\d{2}[-\/.](?:0?[1-9]|1[0-2])[-\/.](?:0?[1-9]|[12]\d|3[01])\b/',
            '/\b(?:0?[1-9]|[12]\d|3[01])[-\/.](?:0?[1-9]|1[0-2])[-\/.](?:(?:19|20)\d{2}|\d{2})\b/',
            // Prix et quantités légitimes (<= 7 chiffres ou groupe de milliers), sans masquer un bloc précédé de 2+ chiffres type téléphone.
            '/(?<![\pL\pN])(?<!\d{2}[\s.-])(?:\d{1,3}(?:[\s.]\d{3})|\d{1,7})(?:[.,]\d+)?\s*(?:fcfa|f\s*cfa|cfa|xof|eur|euros?|usd|\$|€|kg|g|mg|ml|cl|dl|l|litres?|bouteilles?|paquets?|cartons?|sacs?|pieces?|pièces?|unites?|unités?|units?|km|m|cm|mm)(?![\pL\pN])/iu',
            // Numéros de commande / référence légitimes (alphanumériques ou <= 7 chiffres), sans masquer les groupes type téléphone.
            '/\b(?:commande|order)\s*(?:n[o°]?\s*)?[#:]?\s*(?![\d\s.-]{8,}(?![a-z]))(?:[a-z0-9-]*[a-z][a-z0-9-]*|\d{1,7})(?![\pL\pN]|[\s.-]+\d{2,4}\b)/iu',
            '/\b(?:ref|réf|reference|référence)\s*[:#]?\s*(?![\d\s.-]{8,}(?![a-z]))(?:[a-z0-9-]*[a-z][a-z0-9-]*|\d{1,7})(?![\pL\pN]|[\s.-]+\d{2,4}\b)/iu',
        ];

        foreach ($patterns as $pattern) {
            $texte = preg_replace($pattern, ' ', $texte) ?? $texte;
        }

        return $texte;
    }
}
