<?php

namespace App\Modules\Payment\Domain;

enum StatutPaiement: string
{
    case Initie = 'INITIE';
    case AttenteFonds = 'ATTENTE_FONDS';
    case Sequestre = 'SEQUESTRE';
    case VersementEnvoye = 'VERSEMENT_ENVOYE';
    case AttenteConfirmation = 'ATTENTE_CONFIRMATION';
    case Cloture = 'CLOTURE';
    case Litige = 'LITIGE';
    case Rembourse = 'REMBOURSE';
    case Echec = 'ECHEC';

    /** @var array<string, array<int, StatutPaiement>> */
    private const TRANSITIONS_AUTORISEES = [
        'INITIE' => [self::AttenteFonds, self::Echec],
        'ATTENTE_FONDS' => [self::Sequestre, self::Echec],
        'SEQUESTRE' => [self::VersementEnvoye, self::Litige],
        'VERSEMENT_ENVOYE' => [self::AttenteConfirmation],
        'ATTENTE_CONFIRMATION' => [self::Cloture, self::Litige],
        'LITIGE' => [self::Cloture, self::Rembourse],
        'CLOTURE' => [],
        'ECHEC' => [],
        'REMBOURSE' => [],
    ];

    public function peutTransitionnerVers(StatutPaiement $destination): bool
    {
        return in_array($destination, self::TRANSITIONS_AUTORISEES[$this->value], true);
    }

    public function verifierTransition(StatutPaiement $destination): void
    {
        if (! $this->peutTransitionnerVers($destination)) {
            throw new TransitionPaiementInterdite(
                sprintf(
                    'Transition de %s vers %s non autorisée',
                    $this->value,
                    $destination->value
                )
            );
        }
    }
}
