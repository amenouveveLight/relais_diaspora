<?php

namespace App\Modules\Moderation\Domain;

enum TypeDetection: string
{
    case Telephone = 'TELEPHONE';
    case Email = 'EMAIL';
    case ReseauSocial = 'RESEAU_SOCIAL';
    case ContactResponsable = 'CONTACT_RESPONSABLE';
    case Contournement = 'CONTOURNEMENT';
    case DemandeContact = 'DEMANDE_CONTACT';
}
