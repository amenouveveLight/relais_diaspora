<?php

use App\Modules\Requests\Domain\StatutMission;
use App\Modules\Requests\Domain\TransitionMission;

it('autorise uniquement les transitions métier prévues', function () {
    $transitions = [
        [StatutMission::Attribuee, StatutMission::EnCours],
        [StatutMission::Attribuee, StatutMission::Annulee],
        [StatutMission::EnCours, StatutMission::PreuveDeposee],
        [StatutMission::EnCours, StatutMission::Annulee],
        [StatutMission::PreuveDeposee, StatutMission::EnRoute],
        [StatutMission::PreuveDeposee, StatutMission::Annulee],
        [StatutMission::EnRoute, StatutMission::Livree],
        [StatutMission::EnRoute, StatutMission::Annulee],
        [StatutMission::Livree, StatutMission::Confirmee],
        [StatutMission::Livree, StatutMission::Annulee],
    ];

    foreach ($transitions as [$de, $vers]) {
        expect(TransitionMission::estTransitionValide($de, $vers))
            ->toBeTrue("{$de->value} -> {$vers->value} devrait être permis.");
    }
});

it('refuse tout couple de statuts hors de la machine à états', function () {
    $transitionsAutorisees = [
        'ATTRIBUEE:EN_COURS',
        'ATTRIBUEE:ANNULEE',
        'EN_COURS:PREUVE_DEPOSEE',
        'EN_COURS:ANNULEE',
        'PREUVE_DEPOSEE:EN_ROUTE',
        'PREUVE_DEPOSEE:ANNULEE',
        'EN_ROUTE:LIVREE',
        'EN_ROUTE:ANNULEE',
        'LIVREE:CONFIRMEE',
        'LIVREE:ANNULEE',
    ];

    foreach (StatutMission::cases() as $de) {
        foreach (StatutMission::cases() as $vers) {
            $cle = $de->value.':'.$vers->value;
            if (in_array($cle, $transitionsAutorisees, true)) {
                continue;
            }

            expect(TransitionMission::estTransitionValide($de, $vers))
                ->toBeFalse("{$cle} ne doit pas être permis.");
        }
    }
});
