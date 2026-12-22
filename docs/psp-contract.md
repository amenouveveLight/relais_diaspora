# Contrat du Simulateur PSP

## Vue d'ensemble

Le simulateur PSP est un service Node.js qui imite le comportement d'un prestataire de paiement mobile (FedaPay, Orange Money, MTN Mobile Money, etc.). Il expose une API HTTP pour l'initialisation des paiements et envoie des webhooks pour notifier l'API backend des événements de paiement.

## Scénarios supportés

Le simulateur supporte 4 scénarios déterminés par le préfixe de la référence de paiement :

| Préfixe de référence | Scénario | Comportement |
|---------------------|----------|--------------|
| `success-` | Succès | FONDS_CONFIRMES → VERSEMENT_CONFIRME |
| `fail-` | Échec | FONDS_REFUSES |
| `delay-` | Retard | FONDS_CONFIRMES → (délai 5s) → VERSEMENT_CONFIRME |
| `reject-` | Rejeu | FONDS_CONFIRMES → FONDS_REFUSES (après confirmation) |

## API HTTP

### POST /api/v1/payment/init

Initialise un paiement auprès du simulateur.

**En-têtes requis :**
- `Content-Type: application/json`
- `X-PSP-Secret: <secret_hmac>` (HMAC-SHA256 de timestamp + "." + body)

**Corps de la requête :**
```json
{
  "reference": "string",
  "amount": "number",
  "currency": "string",
  "callback_url": "string"
}
```

**Réponse (200 OK) :**
```json
{
  "psp_transaction_id": "string",
  "redirect_url": "string",
  "status": "pending"
}
```

**Réponse (400 Bad Request) :**
```json
{
  "error": "string"
}
```

### GET /api/v1/health

Healthcheck du service.

**Réponse (200 OK) :**
```json
{
  "status": "healthy"
}
```

## Webhooks

Le simulateur envoie des webhooks à l'URL de callback pour notifier les événements de paiement.

### En-têtes du webhook

- `Content-Type: application/json`
- `X-PSP-Signature: <hmac_sha256>` (HMAC-SHA256 de timestamp + "." + body)
- `X-PSP-Timestamp: <unix_timestamp>`

### Corps du webhook

```json
{
  "event_id": "string",
  "type": "FONDS_CONFIRMES|FONDS_REFUSES|VERSEMENT_CONFIRME",
  "psp_transaction_id": "string",
  "reference": "string",
  "amount": "number",
  "timestamp": "number"
}
```

### Types d'événements

| Type | Description |
|------|-------------|
| `FONDS_CONFIRMES` | Les fonds ont été confirmés par le client |
| `FONDS_REFUSES` | Les fonds ont été refusés (paiement échoué) |
| `VERSEMENT_CONFIRME` | Le versement vers l'intervenant a été confirmé |

## Séquence des événements par scénario

### Succès (`success-`)

1. `POST /api/v1/payment/init` → réponse avec `psp_transaction_id`
2. Après 2 secondes → webhook `FONDS_CONFIRMES`
3. Après 2 secondes → webhook `VERSEMENT_CONFIRME`

### Échec (`fail-`)

1. `POST /api/v1/payment/init` → réponse avec `psp_transaction_id`
2. Après 2 secondes → webhook `FONDS_REFUSES`

### Retard (`delay-`)

1. `POST /api/v1/payment/init` → réponse avec `psp_transaction_id`
2. Après 2 secondes → webhook `FONDS_CONFIRMES`
3. Après 5 secondes (délai simulé) → webhook `VERSEMENT_CONFIRME`

### Rejeu (`reject-`)

1. `POST /api/v1/payment/init` → réponse avec `psp_transaction_id`
2. Après 2 secondes → webhook `FONDS_CONFIRMES`
3. Après 2 secondes → webhook `FONDS_REFUSES` (versement rejeté)

## Configuration

### Variables d'environnement

| Variable | Description | Requis |
|----------|-------------|--------|
| `PSP_SECRET` | Secret pour la signature HMAC des webhooks | Oui |
| `PSP_PORT` | Port d'écoute du service (interne uniquement) | Non (défaut: 3000) |
| `NODE_ENV` | Environnement d'exécution | Non (défaut: production) |

### Sécurité

- Tous les webhooks sont signés avec HMAC-SHA256
- Le secret est partagé via variable d'environnement
- Le service n'écoute que sur le réseau interne Docker (pas de port publié)
- L'utilisateur qui exécute le service n'est pas root

## Dépendances

- Node.js 24 LTS
- Express.js (version fixée)
- Express-rate-limit (version fixée)
- crypto (module natif Node.js)
