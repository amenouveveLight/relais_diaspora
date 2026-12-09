# Proposition de Finalisation du Module Requests - Relais Diaspora

**Date :** 9 décembre 2026
**Auteur :** MESSANH FOLLY NORNERT
**Branche :** feature/requests-finalisation

---

## 1. Audit des Statuts Actuels

### StatutDemande (3 valeurs)

- `PUBLIEE` - État initial après publication
- `ATTRIBUEE` - Après choix d'une offre
- `ANNULEE` - Annulée (transitions non implémentées)

### StatutOffre (4 valeurs)

- `EN_ATTENTE` - État initial après dépôt
- `RETENUE` - Offre choisie par le client
- `REFUSEE` - Autres offres refusées lors du choix
- `RETIREE` - Retirée par l'intervenant (transitions non implémentées)

### Transitions existantes

| De | Vers | Acteur | Cas d'usage | Implémenté |
|---|---|---|---|---|
| - | PUBLIEE | Client | PublierDemande | ✅ |
| - | EN_ATTENTE | Intervenant | DeposerOffre | ✅ |
| PUBLIEE | ATTRIBUEE | Client | ChoisirOffre | ✅ |
| EN_ATTENTE | RETENUE | Système (via ChoisirOffre) | ChoisirOffre | ✅ |
| EN_ATTENTE | REFUSEE | Système (via ChoisirOffre) | ChoisirOffre | ✅ |

### Contraintes existantes (CHECK SQL)

**Table demandes :**
- `type IN ('COURSE','SERVICE','MAISON','CONSTRUCTION')`
- `statut IN ('PUBLIEE','ATTRIBUEE','ANNULEE')`
- `budget_max IS NULL OR budget_max > 0`
- `type <> 'COURSE' OR budget_max IS NOT NULL`

**Table offres :**
- `statut IN ('EN_ATTENTE','RETENUE','REFUSEE','RETIREE')`
- `montant > 0`
- `delai_jours > 0`
- Index partiel : une seule offre RETENUE par demande
- Unique : (demande_id, intervenant_id)

### Invariants existants
- Une demande ATTRIBUEE a exactement une offre RETENUE (index partiel)
- Une demande non attribuée n'a aucune offre RETENUE
- Dépôt d'offre uniquement sur demande PUBLIEE
- Une offre par intervenant par demande

---

## 2. Machine à États Proposée

### Diagramme de transitions des demandes

```
          Publication
              ↓
          PUBLIEE ───────────────────────────────────────┐
              │                                         │
              │ (délai expiré sans offre)               │
              ↓                                         │
          EXPIREE                                       │
              │                                         │
              │ (réactivation)                           │
              └─────────────────────────────────────────→│
                                                          │
          Choix d'offre                                  │
              ↓                                         │
          ATTRIBUEE ──────────────┐                      │
              │                   │                      │
              │ (clôture mission)  │                      │
              ↓                   │                      │
          CLOTURE                │                      │
                                   │                      │
      Annulation par demandeur   │                      │
              │                   │                      │
              └───────────────────┴──────────────────────┘
                                     ↓
                                 ANNULEE
```

### Diagramme de transitions des offres

```
          Dépôt
              ↓
          EN_ATTENTE ───────────────────────┐
              │                             │
              │ (retrait par intervenant)    │
              ↓                             │
          RETIREE                            │
              │                             │
              │ (délai expiré)               │
              ↓                             │
          EXPIREE                            │
                                             │
          Choix du client                    │
              ↓                             │
          RETENUE                            │
              │                             │
              │ (échec mission)              │
              ↓                             │
          ECHEC                             │
                                             │
          Autres offres lors du choix       │
              ↓                             │
          REFUSEE                            │
                                             │
      Annulation de la demande              │
              │                             │
              └─────────────────────────────┘
```

### Tableau des transitions (demandes)

| De | Vers | Acteur | Effets de bord | Code HTTP |
|---|---|---|---|---|
| - | PUBLIEE | Client | Initialise date_creation | 201 |
| PUBLIEE | ATTRIBUEE | Client | Offre → RETENUE, autres → REFUSEE | 200 |
| PUBLIEE | EXPIREE | Système (commande) | Si aucune offre ET délai dépassé | 200 |
| EXPIREE | PUBLIEE | Client | Réactivation (réinitialise date_creation) | 200 |
| PUBLIEE | ANNULEE | Client | Motif obligatoire, date_cloture = now() | 200 |
| EXPIREE | ANNULEE | Client | Motif obligatoire, date_cloture = now() | 200 |
| ATTRIBUEE | CLOTURE | Système (mission) | Date_cloture = now() | 200 |
| CLOTURE | - | - | État terminal | - |
| ANNULEE | - | - | État terminal | - |

### Tableau des transitions (offres)

| De | Vers | Acteur | Effets de bord | Code HTTP |
|---|---|---|---|---|
| - | EN_ATTENTE | Intervenant | Initialise date_creation | 201 |
| EN_ATTENTE | RETENUE | Système (via ChoisirOffre) | Demande → ATTRIBUEE | 200 |
| EN_ATTENTE | REFUSEE | Système (via ChoisirOffre) | - | 200 |
| EN_ATTENTE | RETIREE | Intervenant | Motif obligatoire | 200 |
| EN_ATTENTE | EXPIREE | Système (commande) | Si délai dépassé | 200 |
| RETENUE | ECHEC | Système (mission) | Demande → PUBLIEE (réouverture) | 200 |
| RETIREE | - | - | État terminal | - |
| EXPIREE | - | - | État terminal | - |
| REFUSEE | - | - | État terminal | - |
| ECHEC | - | - | État terminal | - |

---

## 3. Invariants Proposés

1. **Une demande ATTRIBUEE a exactement une offre RETENUE** (déjà existant via index partiel)
2. **Une demande non attribuée n'a aucune offre RETENUE** (déjà existant via index partiel)
3. **Aucun dépôt ni acceptation hors PUBLIEE** (déjà existant via DemandeFermee)
4. **Un statut terminal ne change plus** : ANNULEE, CLOTURE pour demandes ; RETIREE, EXPIREE, REFUSEE, ECHEC pour offres
5. **Une demande EXPIREE ne peut recevoir de nouvelles offres** (comme ANNULEE)
6. **Une offre RETENUE ne peut être retirée** (seule la demande peut être annulée)

---

## 4. Colonnes Ajoutées Proposées

### Table demandes

- `date_modification` (timestampTz, nullable) - Dernière modification du statut
- `date_cloture` (timestampTz, nullable) - Date de clôture (ANNULEE ou EXPIREE)
- `motif_annulation` (text, nullable) - Motif de l'annulation
- `expire_le` (date, nullable) - Date d'expiration calculée à la création

### Table offres

- `date_modification` (timestampTz, nullable) - Dernière modification du statut
- `date_cloture` (timestampTz, nullable) - Date de clôture (statuts terminaux)
- `motif_retrait` (text, nullable) - Motif du retrait
- `expire_le` (date, nullable) - Date d'expiration calculée à la création

---

## 5. Table de Traçabilité Proposée

### Table transitions_demandes_offres

| Colonne | Type | Description |
|---|---|---|
| id_transition | bigint (PK) | Identifiant unique |
| entite | enum('DEMANDE', 'OFFRE') | Type d'entité |
| entite_id | bigint | id_demande ou id_offre |
| ancien_statut | string (nullable) | NULL pour création |
| nouveau_statut | string | Nouveau statut |
| acteur_id | bigint (nullable) | id_utilisateur ou NULL pour système |
| acteur_type | enum('CLIENT', 'INTERVENANT', 'RESPONSABLE', 'SYSTEME') | Type d'acteur |
| motif | text (nullable) | Motif de la transition |
| date_transition | timestampTz | Date de la transition |

**Règles :**
- Insertion en ajout seul, jamais UPDATE ni DELETE
- Interdiction de DELETE via RLS sur le rôle applicatif

---

## 6. Points à Trancher - Réponses Validées

### 6.1 Annulation par l'intervenant retenu ✅ VALIDÉ

**Décision :** Option A (demande revient à PUBLIEE, offre passe à RETIREE), **uniquement avant le séquestre**.

**Parades identifiées :**
- L'intervenant ne peut annuler après le séquestre (passe par litige + responsable)
- La visibilité de l'adresse précise se calcule sur l'offre actuellement RETENUE (test requis après annulation)
- Alertes pour responsables au-delà de N annulations d'un même intervenant (paramétrable)
- Déjà bloqué par UNIQUE (demande_id, intervenant_id) pour éviter de revenir sur la même demande

### 6.2 Durée de vie d'une demande et d'une offre ✅ VALIDÉ

**Décision :** Option C (paramètre en base + constante de domaine par défaut), **avec colonne `expire_le` stockée et vérification à chaque action**.

**Valeurs par défaut :**
- Demande : 7 jours
- Offre : 3 jours

**Règle de sécurité :** Le cas d'usage vérifie `expire_le` à chaque action (déposer, accepter). La sécurité ne dépend pas d'une tâche planifiée.

**Règle additionnelle :** Une offre n'expire jamais après sa demande.

**Note :** Le scheduler `php artisan schedule:work` sera nécessaire sur le réseau `app` si l'expiration est implémentée.

### 6.3 Statut d'une demande expirée ✅ VALIDÉ

**Décision :** EXPIREE (événement système, distinct de ANNULEE).

**Impact :** Mise à jour requise de : enum StatutDemande, CHECK demandes.statut, test d'alignement, schéma OpenAPI, dictionnaire de données.

### 6.4 Transitions dépendant des missions (J4) et du paiement (J6) ✅ VALIDÉ

**Décision :** Option A (documenter dans ADR, pas de code mort).

**Action :** Créer `docs/adr/0004-cycle-de-vie-demandes-offres.md` avec les futurs états et transitions.

**Tests futurs :** Marquer avec `todo()` de Pest pour signaler sans exécuter. Aucun cas d'enum tant que la migration correspondante n'existe pas.

### 6.5 Table de traçabilité ✅ VALIDÉ AVEC MODIFICATIONS

**Structure modifiée :**
| Colonne | Modification |
|---|---|
| `demande_id` (FK nullable) | Remplace `entite` |
| `offre_id` (FK nullable) | Remplace `entite_id` |
| CHECK | Exactement une des deux clés étrangères non nulle |
| `motif` | Code contrôlé (ex: ANNULATION_INTERVENANT) + CHECK, pas texte libre |
| `acteur_id` | Nullable (NULL pour SYSTEME) |
| CHECK | `acteur_type = 'SYSTEME'` si et seulement si `acteur_id` est nul |
| `acteur_type` | Ajouter ADMINISTRATEUR |
| `ancien_statut` | Nullable (pour création) |
| `date_transition` | Renommé en `date_creation` (cohérence avec autres tables) |
| UPDATED_AT | NULL (pas de UPDATE autorisé) |
| Déclencheur PostgreSQL | Refuse DELETE et UPDATE |

**Règles d'implémentation :**
- La ligne de trace s'écrit dans la même transaction que le changement de statut
- Un seul point d'entrée modifie un statut
- Index sur `(demande_id, date_creation)` et `(offre_id, date_creation)`

### 6.6 Invariants ✅ VALIDÉ AVEC CORRECTIONS

**Invariants reformulés :**
1. **Seule une demande PUBLIEE et non périmée reçoit des offres** (généralisation)
2. **Une offre RETENUE ne quitte cet état que par un cas d'usage d'annulation tracé** (intervenant avant séquestre, client, ou responsable), jamais par retrait libre ni après livraison
3. **Statuts terminaux :**
   - Demande : ANNULEE, EXPIREE
   - Offre : REFUSEE, RETIREE, EXPIREE
   - **Note :** ATTRIBUEE et RETENUE ne sont PAS terminaux (à cause de l'option A)

**Invariants ajoutés :**
4. Une demande ATTRIBUEE a **exactement une** offre RETENUE, et réciproquement (index partiel + test de cohérence)
5. Aucune modification de statut sans ligne de trace, et inversement
6. Une offre périmée ne peut pas être acceptée (409), même si la tâche d'expiration n'a pas tourné
7. **Policy :** Qui peut annuler quoi :
   - Client : sa demande
   - Intervenant : son offre RETENUE (avant séquestre)
   - Responsable : les deux, avec motif
8. Test de toutes les paires d'états pour vérifier que seules les transitions autorisées sont acceptées

## 7. Table de Traçabilité Modifiée

### Table transitions_demandes_offres

| Colonne | Type | Description |
|---|---|---|
| id_transition | bigint (PK) | Identifiant unique |
| demande_id | bigint (FK nullable) | id_demande (une des deux clés doit être non nulle) |
| offre_id | bigint (FK nullable) | id_offre (une des deux clés doit être non nulle) |
| ancien_statut | string (nullable) | NULL pour création |
| nouveau_statut | string | Nouveau statut |
| acteur_id | bigint (nullable) | id_utilisateur ou NULL pour système |
| acteur_type | enum('CLIENT', 'INTERVENANT', 'RESPONSABLE', 'ADMINISTRATEUR', 'SYSTEME') | Type d'acteur |
| motif_code | string (nullable) | Code contrôlé (ex: ANNULATION_INTERVENANT) |
| date_creation | timestampTz | Date de la transition |

**CHECK SQL :**
- Exactement une des deux clés étrangères non nulle
- `acteur_type = 'SYSTEME'` si et seulement si `acteur_id` est nul
- `motif_code` dans une liste de codes autorisés

**Déclencheur PostgreSQL :**
- Refuse DELETE sur cette table
- Refuse UPDATE sur cette table

**Règles d'implémentation :**
- La ligne de trace s'écrit dans la même transaction que le changement de statut
- Un seul point d'entrée modifie un statut
- Index sur `(demande_id, date_creation)` et `(offre_id, date_creation)`

---

## 8. Ordre de Travail Proposé

1. **Écrire l'ADR 0004** (`docs/adr/0004-cycle-de-vie-demandes-offres.md`) avec les décisions validées
2. **Migrations** :
   - Ajouter `expire_le` sur `demandes` et `offres`
   - Ajouter CHECK des statuts avec EXPIREE
   - Créer table `transitions_demandes_offres` avec déclencheur
3. **Enums PHP** : Mettre à jour `StatutDemande` et `StatutOffre` avec EXPIREE, tests d'alignement avec la base
4. **Machine à états** dans le Domain avec test de toutes les paires d'états
5. **Cas d'usage** : Annulation (demande et offre), expiration
6. **Traçabilité** : Intégrer l'écriture de trace dans les transactions
7. **Mise à jour** : Dictionnaire de données, `openapi.yaml`
8. **Tests** : Tous les tests de transitions, autorisations, invariants

---

## 9. Note sur l'Expiration

L'expiration n'étant pas dans le cahier des charges, si vous préférez ne pas l'implémenter pour le moment, retirez les points suivants :
- Colonne `expire_le` sur `demandes` et `offres`
- Statut EXPIREE
- Scheduler Docker
- Cas d'usage d'expiration

Les points restants (annulation, traçabilité, invariants sans expiration) suffisent à finaliser le module sans l'expiration.

---

## 10. État de l'Implémentation

**Ce qui a été livré :**
- ✅ ADR 0004 : cycle de vie documenté, expiration repoussée à après J6
- ✅ Migrations exécutées (colonnes et table de traçabilité)
- ✅ Exceptions de domaine créées (DemandeTerminee, OffreTerminee)
- ✅ Cas d'usage implémentés (AnnulerDemande, RetirerOffre)
- ✅ Contrôleurs HTTP mis à jour avec nouvelles routes
- ✅ Tests de schéma passés (16 tests, 30 assertions)
- ✅ Déclencheurs PostgreSQL no DELETE/UPDATE vérifiés

**Ce qui reste à faire :**
- ❌ Tests d'intégration pour les transitions d'annulation
- ❌ Tests d'autorisation (401, 403, 404)
- ❌ Tests de paires d'états (toutes les transitions)
- ❌ Tests de concurrence (verrou, modèle périmé)
- ❌ Tests de protection adresse précise après annulation
- ❌ Mise à jour OpenAPI
- ❌ Mise à jour dictionnaire de données
- ❌ Code review
- ❌ Security review
