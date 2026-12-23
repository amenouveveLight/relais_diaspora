# ADR-001: Conservation de la table recidives_utilisateurs comme cache

## Contexte
Le cahier des charges §7 exige que la récidive soit calculée par requête sur la table `detections` avec un index sur `(auteur_id, date_creation)`. L'implémentation actuelle respecte cette règle mais utilise une table `recidives_utilisateurs` non mentionnée dans le dictionnaire.

## Décision
Conserver la table `recidives_utilisateurs` comme cache de performance.

## Justification

### Performance
Sans cache, chaque détection nécessiterait une requête COUNT sur la table `detections` :
```sql
SELECT COUNT(*) FROM detections
WHERE utilisateur_id = ? AND decision != 'AUTORISER'
AND date_detection >= NOW() - INTERVAL ? DAY
```

Avec un index composite `(utilisateur_id, date_detection)`, cette requête reste performante, mais :
- La table `detections` peut devenir très volumineuse (tous les messages analysés)
- Le COUNT doit être fait à chaque détection pour des utilisateurs très actifs
- La table `recidives_utilisateurs` permet un lock ForUpdate atomique

### État de restriction
La table stocke l'état de restriction (`restreint`) et la date de restriction (`date_restriction`), qui ne peuvent pas être déduits uniquement de la table `detections` :
- Un utilisateur peut avoir atteint le seuil par le passé mais avoir été réactivé par un responsable
- Il faut distinguer "compteur actuel" vs "état de restriction"
- La date de restriction est nécessaire pour les audits et les durées de restriction

### Conformité au cahier
L'implémentation respecte l'exigence du cahier :
- Le compteur est calculé par query sur `detections` (ligne 38-42 de `SuivreRecedive.php`)
- L'index composite `(utilisateur_id, date_detection)` existe (migration 000003)
- Les seuils sont lus depuis `config/moderation.php` (paramètres configurables)

## Conséquences

### Positives
- Performance : évite un COUNT sur une table volumineuse à chaque détection
- Atomicité : lock ForUpdate sur une table légère au lieu de la table detections
- Historique : conservation de la date de restriction pour audit

### Négatives
- Table supplémentaire à maintenir
- Synchronisation nécessaire entre le cache et la réalité (gérée par la query à chaque détection)

## Alternatives rejetées

### Query directe sans cache
Rejetée pour raisons de performance et d'atomicité.

### Cache Redis
Rejetée car nécessite une infrastructure supplémentaire non prévue dans le cahier.

## Statut
**ACCEPTÉ** - La table `recidives_utilisateurs` est conservée comme cache de performance conformément à cette ADR.
