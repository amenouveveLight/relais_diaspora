# ADR 0006 : Code de remise en HMAC (hash) stocké, jamais exposé

## Contexte
Le cahier exige un code de remise à usage unique pour confirmer la livraison. Le code doit être vérifié mais jamais exposé aux logs ou aux réponses API. La sécurité exige qu'un attaquant ne puisse pas déduire ou récupérer le code.

## Options

1. **Code en clair stocké** : Stocker le code en clair en base de données
   - Avantage : Vérification simple
   - Inconvénient : Si la base est compromise, tous les codes sont exposés

2. **Code en clair stocké, hash exposé** : Stocker en clair, envoyer le hash dans les réponses
   - Avantage : Le code reste secret
   - Inconvénient : Le hash peut être utilisé pour tester des codes par force brute

3. **Code hashé (HMAC), jamais exposé** : Stocker uniquement le hash (HMAC-SHA256 avec secret applicatif), retourner le code en clair uniquement lors de sa création
   - Avantage : Même si la base est compromise, les codes ne sont pas récupérables
   - Inconvénient : Nécessite un secret applicatif sécurisé

## Décision
Stocker uniquement le hash HMAC-SHA256 du code dans `missions.code_remise_hash`. Le code en clair n'est retourné que lors de sa création (`afficherCodeRemise`). Une fois consommé, le hash reste mais ne peut plus être validé avec le même code. Le secret HMAC est stocké dans les variables d'environnement.

## Conséquences
+ Même compromission de la base n'expose pas les codes de remise
+ Le code n'est jamais exposé dans les logs ni les réponses après création
+ Nécessite de protéger la variable d'environnement du secret HMAC
- Le code ne peut être régénéré sans invalider le précédent
