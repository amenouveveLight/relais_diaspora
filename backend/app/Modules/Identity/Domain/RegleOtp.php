<?php

namespace App\Modules\Identity\Domain;

use DateTimeImmutable;

final class RegleOtp
{
    public const DUREE_MINUTES = 5;

    public const TENTATIVES_MAX = 5;

    public static function expireLe(DateTimeImmutable $maintenant): DateTimeImmutable
    {
        return $maintenant->modify('+'.self::DUREE_MINUTES.'minutes');

    }

    public static function etat(
        DateTimeImmutable $expireLe,
        int $tentatives,
        ?DateTimeImmutable $utiliseLe,
        DateTimeImmutable $maintenant,

    ): EtatOtp {
        return match (true) {
            $utiliseLe !== null => EtatOtp::Consomme,
            $maintenant > $expireLe => EtatOtp::Expire,
            $tentatives >= self::TENTATIVES_MAX => EtatOtp::Epuise,
            default => EtatOtp::Valide,
        };
    }
}
