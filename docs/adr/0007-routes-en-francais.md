# ADR 0007 : Routes API en français

## Contexte
Le cahier des charges est rédigé en français et exige des routes en français sous `/api/v1`. L'équipe de développement parle français et les futurs clients sont francophones.

## Options

1. **Routes en anglais** : Utiliser les conventions REST anglaises (auth/login, requests, offers)
   - Avantage : Convention internationale de l'industrie
   - Inconvénient : Décalage avec le cahier des charges et l'équipe

2. **Routes en français** : Utiliser les termes du cahier (auth/login, demandes, offres)
   - Avantage : Cohérence avec le cahier, plus naturel pour l'équipe
   - Inconvénient : Non conventionnel pour les développeurs internationaux

3. **Routes bilingues** : Aliases en anglais et français
   - Avantage : Flexibilité
   - Inconvénient : Confusion, maintenance double

## Décision
Routes en français sous `/api/v1`, comme demandé dans le cahier. Les terminologies correspondent exactement aux modules et concepts métier français (demandes, offres, missions, étapes, litiges).

## Conséquences
+ Cohérence totale avec le cahier des charges
+ Équipe francophone à l'aise
- Moins conventionnel pour les développeurs internationaux
- Nécessite une traduction précise pour les futures équipes mobile
