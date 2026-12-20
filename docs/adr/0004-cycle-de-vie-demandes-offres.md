# ADR 0004 : Cycle de vie des demandes et des offres

## Contexte
Le cahier exige une machine à états pour les demandes (publiée, attribuée, annulée) et les offres (en attente, retenue, refusée). L'expiration, le séquestre et la clôture des missions sont prévus pour J4 et J6, mais la sécurité impose que toute transition soit contrôlée côté serveur. Une erreur courante est d'ajouter du code mort (enums sans migration, transitions impossibles) qui diverge de la base.

## Décision
L'expiration est repoussée à après J6 (si le temps le permet). Les statuts futurs (mission EN_COURS, paiement SEQUESTRE, etc.) sont documentés dans cet ADR mais non implémentés tant que les tables correspondantes n'existent pas. Les tests de ces transitions sont marqués avec `todo()` de Pest pour signaler leur absence sans échouer la suite. Le module Requests ne contient aucun code conditionnel ni commentaire de statut qui ferait référence à un état non disponible en base.

**Statuts actuels (implémentés) :**
- Demande : PUBLIEE, ATTRIBUEE, ANNULEE
- Offre : EN_ATTENTE, RETENUE, REFUSEE, RETIREE

**Statuts futurs (J4/J6, documentés uniquement) :**
- Demande : EXPIREE, CLOTURE
- Offre : EXPIREE, ECHEC
- Mission : EN_COURS, EN_ROUTE, LIVREE, CONFIRMEE
- Paiement : INITIE, SEQUESTRE, VERSEMENT, LITIGE, REMBOURSE

**Invariants à respecter :**
- Une demande ATTRIBUEE a exactement une offre RETENUE, et réciproquement
- Seule une demande PUBLIEE reçoit des offres
- Une offre RETENUE ne quitte cet état que par un cas d'usage d'annulation tracé (intervenant avant séquestre, client, ou responsable)
- ATTRIBUEE et RETENUE ne sont PAS des états terminaux (à cause de l'annulation possible avant séquestre)
- Les états terminaux (ANNULEE, REFUSEE, RETIREE) ne changent plus
- Aucune modification de statut sans ligne de trace, et inversement
- Chaque changement de statut écrit sa trace dans la même transaction

**Règles d'annulation :**
- Client peut annuler sa demande (motif obligatoire)
- Intervenant peut annuler son offre RETENUE uniquement avant le séquestre (motif obligatoire)
- Après séquestre, l'annulation passe par le litige en J6
- Responsable peut annuler demande ou offre avec motif

**Mitigations du risque d'absence d'expiration :**
- Les demandes restent visibles sans limite de temps dans l'interface
- Intervenant peut retirer son offre à tout moment
- Client peut annuler sa demande à tout moment
- Pas de risque de confusion avec états système vs actions humaines (EXPIREE vs ANNULEE)

## Conséquences
+ Séparation claire entre périmètre actuel et futur
+ Tests marqués avec `todo()` signalent les cas à implémenter plus tard
+ Pas de code mort ni d'enum qui diverge de la base
+ Cohérence garantie entre enums, migrations et tests
+ Risque d'absence d'expiration accepté et mitigé
- Les tests de transition échoueront tant que les tables de J4/J6 n'existeront pas
- Les demandes peuvent rester PUBLIEE indéfiniment sans intervention manuelle
