# ADR 0010 : Fichier à trois clés FK contre polymorphisme Laravel

## Contexte
Un fichier peut être attaché à une étape de mission (preuve), à une offre (devis) ou à un profil intervenant (pièce d'identité). Le dictionnaire §12 mentionne cette structure à trois clés.

## Options

1. **Polymorphisme Laravel** : Colonne `fichiable_type` et `fichiable_id`
   - Avantage : Mécanisme Laravel standard
   - Inconvénient : Pas de contrainte SQL de clé étrangère, jointures plus complexes

2. **Trois colonnes FK nullable** : `etape_id`, `offre_id`, `profil_id` avec une contrainte CHECK
   - Avantage : Contraintes SQL, jointures simples
   - Inconvénient : Plus de colonnes, contrainte CHECK spécifique

3. **Tables séparées** : `fichiers_etapes`, `fichiers_offres`, `fichiers_profils`
   - Avantage : Schéma strict
   - Inconvénient : Duplication de la structure fichier

## Décision
Trois colonnes FK nullable (`etape_id`, `offre_id`, `profil_id`) avec une contrainte CHECK garantissant qu'exactement une des trois est non nulle. Chaque FK est une vraie clé étrangère vers sa table cible.

## Conséquences
+ Contraintes SQL garantissent l'intégrité
+ Jointures simples et indexées
+ Pas de perte de typage
- Schéma légèrement plus verbeux
- Ajouter un nouveau type d'attachement nécessite une migration
