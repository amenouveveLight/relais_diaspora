# ADR 0011 : Alertes intégrées dans la table detections

## Contexte
Le dictionnaire §6.2 mentionne une table `alertes` pour les signalements destinés à un responsable. Les migrations n'incluent pas cette table, mais le code contient une décision `Alerter`.

## Options

1. **Table dédiée `alertes`** : Créer une table séparée pour les alertes
   - Avantage : Séparation claire des concepts
   - Inconvénient : Table supplémentaire, jointures nécessaires

2. **Alertes dans `detections` via colonne `decision`** : Utiliser la colonne `decision` de `detections` pour distinguer les alertes
   - Avantage : Une seule table, pas de jointure
   - Inconvénient : Mixe deux concepts (détection et alerte)

## Décision
Ne pas créer de table `alertes`. Les alertes sont représentées par des enregistrements dans `detections` avec `decision = 'ALERTE'`. Le responsable peut lister les détections et filtrer par type de décision. La table `recidives_utilisateurs` sert de cache pour les restrictions actives.

## Conséquences
+ Moins de tables à maintenir
+ Historique complet des alertes dans une seule table
- Le dictionnaire doit être mis à jour pour refléter cette décision
- Le code doit filtrer sur `decision` pour identifier les alertes
