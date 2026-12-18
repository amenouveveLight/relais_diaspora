<?php

namespace App\Modules\Requests\Domain;

final class TransitionMission
{
    private const TRANSITIONS_VALIDES = [
        StatutMission::Attribuee->value => [StatutMission::EnCours->value, StatutMission::Annulee->value],
        StatutMission::EnCours->value => [StatutMission::PreuveDeposee->value, StatutMission::Annulee->value],
        StatutMission::PreuveDeposee->value => [StatutMission::EnRoute->value, StatutMission::Annulee->value],
        StatutMission::EnRoute->value => [StatutMission::Livree->value, StatutMission::Annulee->value],
        StatutMission::Livree->value => [StatutMission::Confirmee->value, StatutMission::Annulee->value],
        StatutMission::Confirmee->value => [],
        StatutMission::Annulee->value => [],
    ];

    public static function estTransitionValide(StatutMission $de, StatutMission $vers): bool
    {
        return in_array($vers->value, self::TRANSITIONS_VALIDES[$de->value], true);
    }

    public static function estEtatFinal(StatutMission $statut): bool
    {
        return empty(self::TRANSITIONS_VALIDES[$statut->value]);
    }

    public static function transitionsPossiblesDepuis(StatutMission $statut): array
    {
        return self::TRANSITIONS_VALIDES[$statut->value];
    }
}
