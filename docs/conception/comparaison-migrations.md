# Comparaison Dictionnaire de Données vs Migrations Réelles

Date : 19 décembre 2026

## Écarts identifiés

### 1. Table `alertes` (manquante dans les migrations)
**Dictionnaire §6.2** : La table `alertes` est mentionnée pour les signalements pour un responsable.
**Migrations** : Aucune migration pour `alertes` n'a été trouvée.
**Action** : La table `alertes` doit être créée ou l'ADR doit expliquer pourquoi elle n'est pas nécessaire.

### 2. Table `detections` - colonne `moderator_decision`
**Dictionnaire §6.1** : La table `detections` n'est pas décrite en détail.
**Migrations** : Une migration spécifique `2026_12_19_005539_add_moderator_decision_to_detections_table.php` ajoute une colonne `moderator_decision`.
**Action** : Mettre à jour le dictionnaire pour inclure cette colonne.

### 3. Table `recidives_utilisateurs`
**Dictionnaire §6.2** : La table est mentionnée pour le suivi de récidive.
**Migrations** : La table existe avec les colonnes `compteur_detections`, `derniere_detection`, `restreint`, `date_restriction`, `restreint_par`.
**ADR 0008** : Explique que le compteur est calculé à la volée depuis `detections` et que cette table sert de cache pour la restriction active.
**Action** : Mettre à jour le dictionnaire pour clarifier le rôle de cache de cette table.

### 4. Colonne `decision` dans `detections`
**Dictionnaire** : Non mentionné.
**Migrations** : La colonne `decision` existe.
**Action** : Ajouter cette colonne au dictionnaire.

## Tables du dictionnaire présentes dans les migrations

| Table Dictionnaire | Table Migration | Statut |
|-------------------|------------------|--------|
| utilisateurs | utilisateurs | ✓ |
| profils_intervenant | profils_intervenant | ✓ |
| codes_otp | codes_otp | ✓ |
| demandes | demandes | ✓ |
| lignes_course | lignes_course | ✓ |
| offres | offres | ✓ |
| missions | missions | ✓ |
| etapes_mission | etapes_mission | ✓ |
| fichiers | fichiers | ✓ |
| messages | messages | ✓ |
| detections | detections | ✓ (avec decision) |
| alertes | **MANQUANTE** | ✗ |
| litiges | litiges | ✓ |
| paiements | paiements | ✓ |
| confirmations_paiement | confirmations_paiement | ✓ |
| ecritures | ecritures | ✓ |
| evenements_psp | evenements_psp | ✓ |
| parametres | parametres | ✓ |
| recidives_utilisateurs | recidives_utilisateurs | ✓ (cache) |

## Actions requises

1. **Créer la migration pour `alertes`** ou supprimer la référence dans le dictionnaire avec un ADR
2. **Mettre à jour le dictionnaire** pour inclure `detections.moderator_decision` et `detections.decision`
3. **Clarifier dans le dictionnaire** le rôle de cache de `recidives_utilisateurs` (référence ADR 0008)
