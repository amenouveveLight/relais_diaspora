# ADR 0004 : Base de données de test séparée avec suffixe *_test

## Contexte
Le cahier des charges exige des tests dans Docker avec une base de données de test. La configuration standard de Laravel utilise une seule base de données pour l'environnement de développement et les tests.

## Options

1. **Base unique** : Utiliser la même base de données pour le développement et les tests
   - Avantage : Configuration simple
   - Inconvénient : Risque de polluer les données de développement avec les tests, impossibilité de tests parallèles

2. **Base séparée avec suffixe** : Créer une base de données dédiée aux tests avec le suffixe `*_test`
   - Avantage : Isolation totale des données, tests parallèles possibles, données de test prévisibles
   - Inconvénient : Configuration légèrement plus complexe

3. **Base séparée avec connexion PostgreSQL dédiée** : Une connexion distincte dans `config/database.php`
   - Avantage : Flexibilité maximale
   - Inconvénient : Configuration plus verbeuse

## Décision
Utiliser une base de données de test séparée avec le suffixe `*_test`. Dans `phpunit.xml`, définir `DB_DATABASE=relais_diaspora_test`. Les migrations et seeders s'exécutent sur cette base avant chaque suite de tests.

## Conséquences
+ Isolation totale des données de test
+ Tests parallèles possibles (chaque processus obtient sa propre base)
+ Pas de risque de corruption des données de développement
- Nécessite d'exécuter les migrations sur la base de test au moins une fois
