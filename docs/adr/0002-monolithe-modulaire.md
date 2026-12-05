# ADR 0002 : Monolithe modulaire par domaines

## Contexte
Le cahier impose un monolithe modulaire, API d'abord, avec cinq modules (Identity, Requests, Messaging, Moderation, Payment) et des couches séparées. Délai : 8 jours, en binôme.

## Décision
Un seul déploiement Laravel. Chaque module vit dans `app/Modules/<Module>` avec quatre couches : Domain, Application, Infrastructure, Http. Un module n'utilise que le Domain des autres. Ces règles sont vérifiées par des tests d'architecture Pest. Les migrations vivent dans le module propriétaire de la table.

## Conséquences
+ Frontières testées, extraction possible plus tard.
+ Code retrouvable par domaine métier.
- Plus de dossiers qu'un Laravel classique.
- Pas de relation Eloquent entre modules : seules les clés étrangères en base les relient.
