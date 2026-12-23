# Politiques de Conservation des Données

Ce document définit les durées de conservation des données personnelles et les commandes de purge associées, conformément au RGPD.

## Tableau des Durées de Conservation

| Table | Données | Durée de conservation | Justification |
|-------|---------|----------------------|---------------|
| `codes_otp` | Codes OTP expirés/non utilisés | 7 jours après expiration | Logs de sécurité, audit |
| `messages` | Messages de chat | 2 ans après création | Traçabilité des échanges clients |
| `fichiers` | Fichiers uploadés | 3 ans après dépôt | Preuves légales, justificatifs |
| `detections` | Detections de modération | 6 mois | Analyse statistique, amélioration |
| `recidives_utilisateurs` | Historique recidives | 1 an après dernière infraction | Suivi comportement |
| `paiements` | Transactions validées | 5 ans (obligation légale) | Comptabilité, fiscalité |
| `evenements_psp` | Événements PSP | 1 an | Audit de paiement |
| `confirmations_paiement` | Confirmations de paiement | 2 ans | Preuves de transaction |
| `ecritures` | Écritures comptables | 10 ans (obligation légale) | Comptabilité |
| `jobs` | Jobs exécutés | 30 jours | Debug, monitoring |
| `cache` | Cache | 24h | Performance |

## Données Conservées Indéfiniment

- `utilisateurs` (jusqu'à suppression/anonymisation par l'utilisateur)
- `parametres` (configuration système)
- `demandes`, `offres`, `missions` (historique des transactions)

## Commandes de Purge

### Purge des codes OTP expirés (7 jours)

```bash
php artisan purge:otp-expire
```

### Purge des messages anciens (2 ans)

```bash
php artisan purge:messages
```

### Purge des fichiers anciens (3 ans)

```bash
php artisan purge:fichiers
```

### Purge des détections de modération (6 mois)

```bash
php artisan purge:detections
```

### Purge des jobs exécutés (30 jours)

```bash
php artisan purge:jobs
```

### Purge complète (toutes les données temporaires)

```bash
php artisan purge:all
```

## Planification Automatique

Les commandes de purge sont planifiées via Laravel Scheduler dans `bootstrap/app.php` :

```php
->withSchedule(function (Scheduling $schedule): void {
    $schedule->command('purge:otp-expire')->daily();
    $schedule->command('purge:messages')->weekly();
    $schedule->command('purge:fichiers')->monthly();
    $schedule->command('purge:detections')->monthly();
    $schedule->command('purge:jobs')->daily();
})
```

## Droit à l'Oubli

Lorsqu'un utilisateur demande la suppression de son compte :
1. Anonymiser les données strictement nécessaires (historique des transactions)
2. Supprimer les données personnelles (messages, fichiers, OTP)
3. Marquer le compte comme `SUPPRIME` avec `supprime_le = now()`

## Audit

Chaque purge doit être loggée pour traçabilité :
- Date et heure de la purge
- Nombre d'enregistrements supprimés
- Commande exécutée
- Exécuté par (si applicable)
