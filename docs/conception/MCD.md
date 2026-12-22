# Modèle Conceptuel de Données (MCD) - Relais Diaspora

## Entités et relations

```
[UTILISATEUR] --(1,1)--(0,N)-- [DEMANDE]
[UTILISATEUR] --(0,1)--(0,N)-- [PROFIL_INTERVENANT]
[UTILISATEUR] --(0,N)--(0,N)-- [OFFRE]
[UTILISATEUR] --(0,N)--(0,N)-- [MISSION] (client)
[UTILISATEUR] --(0,N)--(0,N)-- [MISSION] (intervenant)
[UTILISATEUR] --(0,N)--(0,N)-- [CODE_OTP]
[UTILISATEUR] --(0,N)--(0,N)-- [DETECTION]
[UTILISATEUR] --(0,1)--(0,1)-- [RECIDIVE_UTILISATEUR]
[UTILISATEUR] --(0,N)--(0,N)-- [MESSAGE]

[DEMANDE] --(1,1)--(0,N)-- [LIGNE_COURSE]
[DEMANDE] --(1,1)--(0,N)-- [OFFRE]
[DEMANDE] --(1,1)--(0,1)-- [MISSION]
[DEMANDE] --(0,N)--(0,N)-- [MESSAGE]

[OFFRE] --(1,1)--(0,1)-- [MISSION]
[OFFRE] --(0,N)--(0,N)-- [FICHIER]

[MISSION] --(1,1)--(0,N)-- [ETAPE_MISSION]
[MISSION] --(1,1)--(0,1)-- [PAIEMENT]
[MISSION] --(0,N)--(0,N)-- [ETAPE_MISSION] (acteur)

[ETAPE_MISSION] --(0,N)--(0,N)-- [FICHIER]

[PAIEMENT] --(1,1)--(0,N)-- [CONFIRMATION_PAIEMENT]
[PAIEMENT] --(1,1)--(0,N)-- [ECRITURE]
[PAIEMENT] --(1,1)--(0,1)-- [LITIGE]
[PAIEMENT] --(0,N)--(0,N)-- [EVENEMENT_PSP]

[PROFIL_INTERVENANT] --(0,N)--(0,N)-- [FICHIER]

[PARAMETRE] --(0,N)--(0,N)-- (configuration)
```

## Cardinalités

- Un UTILISATEUR peut créer plusieurs DEMANDES (CLIENT)
- Une DEMANDE appartient à un UTILISATEUR
- Un UTILISATEUR peut avoir un PROFIL_INTERVENANT (INTERVENANT)
- Une DEMANDE peut avoir plusieurs LIGNES_COURSE (type COURSE)
- Une DEMANDE peut recevoir plusieurs OFFRES
- Une OFFRE appartient à une DEMANDE et un UTILISATEUR
- Une OFFRE peut être retenue pour une MISSION
- Une MISSION a un CLIENT et un INTERVENANT
- Une MISSION peut avoir plusieurs ETAPES_MISSION
- Une ETAPE_MISSION peut avoir plusieurs FICHIERS (preuves)
- Un PAIEMENT appartient à une MISSION
- Un PAIEMENT peut avoir plusieurs ECRITURES
- Un PAIEMENT peut avoir un LITIGE
- Un PAIEMENT peut avoir plusieurs CONFIRMATIONS_PAIEMENT
