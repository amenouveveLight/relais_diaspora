<?php

namespace App\Modules\Requests\Domain;

final class RegleOffre
{
    /** Une offre égale au plafond est acceptée. Sans plafond, tout montant est accepté. */
    public static function montantAutorise(?int $budgetMax, int $montant): bool
    {
        return $budgetMax === null || $montant <= $budgetMax;
    }
}
