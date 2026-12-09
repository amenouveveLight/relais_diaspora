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
- `date_cloture` (timestampTz, nullable) - Date de clôture (ANNULEE ou CLOTURE)
- `motif_annulation` (text, nullable) - Motif de l'annulation
- `date_expiration` (date, nullable) - Date d'expiration calculée

### Table offres

- `date_modification` (timestampTz, nullable) - Dernière modification du statut
- `date_cloture` (timestampTz, nullable) - Date de clôture (statuts terminaux)
- `motif_retrait` (text, nullable) - Motif du retrait
- `date_expiration` (date, nullable) - Date d'expiration calculée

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

## 6. Points à Trancher

### 6.1 Annulation par l'intervenant retenu

**Option A :** Demande revient à PUBLIEE, offre passe à RETIREE
- Avantage : Permet de recevoir d'autres offres
- Inconvénient : Plus complexe, l'intervenant peut se rétracter plusieurs fois

**Option B :** Demande passe à ANNULEE, offre passe à RETIREE
- Avantage : Plus simple, empêche les abus
- Inconvénient : Client doit republier

**Ma recommandation : Option A** - Permet une expérience utilisateur plus fluide.

### 6.2 Durée de vie d'une demande et d'une offre

**Option A :** Constante de domaine (ex: 7 jours pour demande, 3 jours pour offre)
- Avantage : Simple, testable
- Inconvénient : Non configurable sans migration

**Option B :** Paramètre en base (table parametres)
- Avantage : Configurable sans code
- Inconvénient : Plus complexe

**Option C :** Paramètre + constante de domaine par défaut
- Avantage : Flexibilité + testabilité
- Inconvénient : Légèrement plus complexe

**Ma recommandation : Option C** - Paramètre en base avec fallback sur une constante de domaine (7 jours demande, 3 jours offre).

**Question subsidiaire :** Une demande expirée sans offre est-elle EXPIREE ou ANNULEE avec un motif ?

**Ma recommandation : EXPIREE** - Distinction importante pour les statistiques et la traçabilité.

### 6.3 Transitions dépendant des missions (J4) et du paiement (J6)

**Statuts additionnels nécessaires (futurs) :**
- Pour missions : EN_COURS, EN_ROUTE, LIVREE, CONFIRMEE
- Pour paiement : INITIE, SEQUESTRE, VERSEMENT, CLOTURE, LITIGE, REMBOURSE, ECHEC

**Transitions à prévoir :**
- ATTRIBUEE → EN_COURS (démarrage mission)
- EN_COURS → CLOTURE (mission terminée sans litige)
- CLOTURE → INITIE (paiement lancé)
- INITIE → SEQUESTRE (fonds bloqués)
- SEQUESTRE → VERSEMENT (paiement confirmé)
- VERSEMENT → CLOTURE (paiement finalisé)

**Ma recommandation :** Documenter ces états dans les commentaires de code et les enums comme "réservé pour J4/J6", sans les implémenter maintenant. Prévoir des méthodes `peutPasserA(MissionEnCours::class)` qui retournent false pour l'instant.

### 6.4 Table de traçabilité

**Structure proposée (ajout seul) :**
```php
entite: enum('DEMANDE', 'OFFRE')
entite_id: bigint
ancien_statut: string|null
nouveau_statut: string
acteur_id: bigint|null
acteur_type: enum('CLIENT', 'INTERVENANT', 'RESPONSABLE', 'SYSTEME')
motif: text|null
date_transition: timestampTz
```

**Ma recommandation :** Oui, avec insertion en ajout seul et contrainte SQL `DELETE denied` sur le rôle applicatif.

---

## 7. En Attente de Validation

**Ce qui a été livré :**
- ✅ Audit des statuts actuels
- ✅ Diagramme de transitions proposé
- ✅ Tableau des transitions proposé
- ✅ Invariants proposés
- ✅ Colonnes ajoutées proposées
- ✅ Structure de la table de traçabilité proposée
- ✅ Points à trancher avec recommandations

**Ce qui n'a PAS été fait (en attente de validation) :**
- ❌ Aucune migration créée
- ❌ Aucun code d'implémentation
- ❌ Aucun test créé
- ❌ Aucune modification des enums PHP

**Prochaines étapes après validation :**
1. Créer les migrations selon la structure proposée
2. Mettre à jour les enums PHP
3. Créer les cas d'usage (AnnulerDemande, RetirerOffre, etc.)
4. Créer les contrôleurs HTTP
5. Écrire les tests pour chaque transition
6. Mettre à jour OpenAPI
