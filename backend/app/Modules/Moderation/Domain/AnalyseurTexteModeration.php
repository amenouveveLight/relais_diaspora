<?php

namespace App\Modules\Moderation\Domain;

interface AnalyseurTexteModeration
{
    public function executer(
        string $texte,
        int $utilisateurId,
        string $typeContenu,
        ?int $contenuId = null
    ): ResultatAnalyse;
}
