<?php

namespace Tests\Unit\Modules\Payment\Domain;

use App\Modules\Payment\Domain\StatutPaiement;
use App\Modules\Payment\Domain\TransitionPaiementInterdite;

test('toutes les transitions autorisees sont valides', function () {
    // INITIE → ATTENTE_FONDS ou ECHEC
    expect(StatutPaiement::Initie->peutTransitionnerVers(StatutPaiement::AttenteFonds))->toBeTrue();
    expect(StatutPaiement::Initie->peutTransitionnerVers(StatutPaiement::Echec))->toBeTrue();

    // ATTENTE_FONDS → SEQUESTRE ou ECHEC
    expect(StatutPaiement::AttenteFonds->peutTransitionnerVers(StatutPaiement::Sequestre))->toBeTrue();
    expect(StatutPaiement::AttenteFonds->peutTransitionnerVers(StatutPaiement::Echec))->toBeTrue();

    // SEQUESTRE → VERSEMENT_ENVOYE ou LITIGE
    expect(StatutPaiement::Sequestre->peutTransitionnerVers(StatutPaiement::VersementEnvoye))->toBeTrue();
    expect(StatutPaiement::Sequestre->peutTransitionnerVers(StatutPaiement::Litige))->toBeTrue();

    // VERSEMENT_ENVOYE → ATTENTE_CONFIRMATION
    expect(StatutPaiement::VersementEnvoye->peutTransitionnerVers(StatutPaiement::AttenteConfirmation))->toBeTrue();

    // ATTENTE_CONFIRMATION → CLOTURE ou LITIGE
    expect(StatutPaiement::AttenteConfirmation->peutTransitionnerVers(StatutPaiement::Cloture))->toBeTrue();
    expect(StatutPaiement::AttenteConfirmation->peutTransitionnerVers(StatutPaiement::Litige))->toBeTrue();

    // LITIGE → CLOTURE ou REMBOURSE
    expect(StatutPaiement::Litige->peutTransitionnerVers(StatutPaiement::Cloture))->toBeTrue();
    expect(StatutPaiement::Litige->peutTransitionnerVers(StatutPaiement::Rembourse))->toBeTrue();
});

test('toutes les transitions non autorisees sont refusees', function () {
    // Test quelques transitions invalides
    expect(StatutPaiement::Cloture->peutTransitionnerVers(StatutPaiement::AttenteFonds))->toBeFalse();
    expect(StatutPaiement::Echec->peutTransitionnerVers(StatutPaiement::AttenteFonds))->toBeFalse();
    expect(StatutPaiement::Rembourse->peutTransitionnerVers(StatutPaiement::Sequestre))->toBeFalse();
    expect(StatutPaiement::Sequestre->peutTransitionnerVers(StatutPaiement::Initie))->toBeFalse();
});

test('transition valide ne leve pas d exception', function () {
    expect(fn () => StatutPaiement::Initie->verifierTransition(StatutPaiement::AttenteFonds))
        ->not->toThrow(TransitionPaiementInterdite::class);
});

test('transition invalide leve une exception', function () {
    expect(fn () => StatutPaiement::Cloture->verifierTransition(StatutPaiement::AttenteFonds))
        ->toThrow(TransitionPaiementInterdite::class);
});

test('les etats finaux ne peuvent pas transitionner', function () {
    $etatsFinaux = [StatutPaiement::Cloture, StatutPaiement::Echec, StatutPaiement::Rembourse];

    foreach ($etatsFinaux as $etat) {
        foreach (StatutPaiement::cases() as $destination) {
            if ($etat !== $destination) {
                expect($etat->peutTransitionnerVers($destination))->toBeFalse();
            }
        }
    }
});
