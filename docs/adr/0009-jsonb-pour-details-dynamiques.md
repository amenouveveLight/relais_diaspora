# ADR 0009 : JSONB pour les détails dynamiques (questions ouvertes du dictionnaire §12)

## Contexte
Le dictionnaire §12 mentionne des "questions ouvertes" : stocker des données flexibles comme les champs spécifiques à chaque type de demande (catégorie pour SERVICE, période pour MAISON, description du chantier pour CONSTRUCTION).

## Options

1. **Tables séparées par type** : Une table `details_service`, `details_maison`, `details_construction`
   - Avantage : Schéma strict, typage fort
   - Inconvénient : Migrations fréquentes, beaucoup de tables pour peu de champs

2. **Colonnes EAV (Entity-Attribute-Value)** : Table clé-valeur générique
   - Avantage : Flexibilité maximale
   - Inconvénient : Requêtes complexes, perte de typage, performance médiocre

3. **JSONB avec validation Laravel** : Colonne `details` JSONB, validation par FormRequest
   - Avantage : Flexibilité sans migrations, typage possible via validation
   - Inconvénient : Pas de contraintes SQL

## Décision
Colonne `details` JSONB dans la table `demandes`. La validation est effectuée côté Laravel via des FormRequest spécifiques à chaque type (`CourseRequest`, `ServiceRequest`, `MaisonRequest`, `ConstructionRequest`). PostgreSQL ne valide pas le schéma JSONB.

## Conséquences
+ Flexibilité sans migrations
+ Validation robuste côté application
- Pas de contraintes SQL sur le schéma JSON
- Nécessite des tests de validation côté Laravel
