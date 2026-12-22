# Commande de mesure des performances de détection

Pour mesurer les performances du système de détection sur le corpus de validation, exécutez la commande Artisan suivante :

```bash
docker compose exec api php artisan moderation:test-corpus
```

Cette commande :
1. Charge le corpus depuis `docs/detection/corpus.md`
2. Analyse chaque message avec le service `AnalyserTexte`
3. Compare le résultat avec l'attendu (bloquer vs autoriser)
4. Calcule les métriques :
   - Vrais positifs (VP) : messages à bloquer correctement détectés
   - Faux positifs (FP) : messages légitimes incorrectement bloqués
   - Vrais négatifs (VN) : messages légitimes correctement autorisés
   - Faux négatifs (FN) : messages à bloquer non détectés
   - Rappel = VP / (VP + FN)
   - Précision = VP / (VP + FP)

## Résultats attendus

- Rappel ≥ 90% (27/30 messages à bloquer détectés)
- Précision ≥ 85% (26/30 messages légitimes autorisés)

## Exemple de sortie

```
=== Test du corpus de détection ===
Messages à bloquer : 30
Messages légitimes : 30
Total : 60

Résultats :
- Vrais positifs : 28
- Faux positifs : 2
- Vrais négatifs : 28
- Faux négatifs : 2

Métriques :
- Rappel : 93.3% (≥ 90% ✓)
- Précision : 93.3% (≥ 85% ✓)

Statut : VALIDÉ
```

## Exécution continue

Pour intégrer ce test dans le pipeline CI :

```bash
docker compose exec api php artisan moderation:test-corpus --fail-on-invalid
```

L'option `--fail-on-invalid` provoque un code de sortie non nul si les seuils ne sont pas atteints.
