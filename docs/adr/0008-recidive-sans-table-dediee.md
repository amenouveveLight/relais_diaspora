# ADR 0008 : Récidive calculée sans table dédiée

## Contexte
Le cahier exige de compter les détections d'un utilisateur sur une fenêtre paramétrable (3 en 7 jours par défaut) pour restreindre les récidivistes. Le dictionnaire de données propose une table `recidives_utilisateurs`.

## Options

1. **Table dédiée avec mise à jour** : Table `recidives_utilisateurs` mise à jour à chaque détection
   - Avantage : Lecture rapide du compteur
   - Inconvénient : Risque d'incohérence entre le compteur et les détections réelles, race conditions

2. **Table dédiée avec trigger** : Table mise à jour par trigger PostgreSQL
   - Avantage : Cohérence garantie
   - Inconvénient : Complexité du trigger, difficulté de test

3. **Calcul à la volée depuis detections** : Compter les détections dans la fenêtre via requête
   - Avantage : Cohérence garantie, pas de duplication de données
   - Inconvénient : Requête légèrement plus lourde

## Décision
Calcul à la volée depuis la table `detections` avec un index sur `(utilisateur_id, date_detection)`. La table `recidives_utilisateurs` existe uniquement comme cache pour la restriction active, mais le compteur de détections est recalculé depuis `detections` avec la clause `WHERE date_detection > NOW() - INTERVAL '7 days'`.

## Conséquences
+ Cohérence garantie entre le compteur et les détections
+ Pas de race conditions
+ Les paramètres de fenêtre peuvent changer sans migration
- Requête légèrement plus lourde à chaque détection
