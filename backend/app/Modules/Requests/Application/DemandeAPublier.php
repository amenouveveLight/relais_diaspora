<?php

namespace App\Modules\Requests\Application;

use App\Modules\Requests\Domain\TypeDemande;

final readonly class DemandeAPublier
{
    /**
     * @param  array<string, mixed>|null  $details
     * @param  list<array{libelle: string, quantite: int, prix_max: int|null}>  $lignes
     */
    public function __construct(
        public int $demandeurId,
        public TypeDemande $type,
        public string $titre,
        public string $description,
        public string $lieu,
        public ?int $budgetMax,
        public ?string $delaiSouhaite,
        public ?array $details,
        public ?string $adressePrecise,
        public array $lignes = [],
    ) {}
}
