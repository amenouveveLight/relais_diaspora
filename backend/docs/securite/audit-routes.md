# Audit des Routes API

Tableau d'audit de toutes les routes selon le cahier des charges §06.

## Légende

- **Auth** : Nécessite authentification (`auth:sanctum`)
- **Rôle** : Rôle requis (CLIENT, INTERVENANT, RESPONSABLE)
- **Autorisation objet** : Vérifie que l'utilisateur a accès à la ressource spécifique
- **Limiteur** : Rate limiter configuré
- **Tests 401/403/404** : Tests existants pour ces codes
- **Champs sensibles ignorés** : Email/téléphone/nom non exposés dans la réponse
- **Non-fuite contacts** : Vérifie qu'aucun contact d'un autre utilisateur n'est exposé

## Tableau d'Audit

| Route | Méthode | Auth | Rôle | Autorisation objet | Limiteur | Tests 401 | Tests 403 | Tests 404 | Champs sensibles ignorés | Non-fuite contacts | Tests existants |
|-------|---------|------|------|-------------------|----------|-----------|-----------|-----------|-------------------------|-------------------|----------------|
| `/api/v1/auth/login` | POST | ❌ | - | - | `connexion` | ⚠️ | - | - | - | - | ⚠️ |
| `/api/v1/auth/register` | POST | ❌ | - | - | `inscription` | - | - | - | - | - | ⚠️ |
| `/api/v1/auth/otp/verify` | POST | ❌ | - | - | `otp` | ⚠️ | - | - | - | - | ⚠️ |
| `/api/v1/auth/logout` | POST | ✅ | - | - | - | ⚠️ | - | - | - | - | ⚠️ |
| `/api/v1/auth/me` | GET | ✅ | - | - | - | ⚠️ | - | - | ✅ | ✅ | ⚠️ |
| `/api/v1/demandes` | GET | ✅ | - | - | - | ⚠️ | - | - | ⚠️ | ⚠️ | ⚠️ |
| `/api/v1/demandes` | POST | ✅ | CLIENT | - | - | ⚠️ | ⚠️ | - | - | - | ⚠️ |
| `/api/v1/demandes/{demande}` | GET | ✅ | - | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ |
| `/api/v1/demandes/{demande}/mission` | GET | ✅ | - | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/demandes/{demande}/offres` | GET | ✅ | CLIENT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ |
| `/api/v1/demandes/{demande}/offres` | POST | ✅ | INTERVENANT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/offres/{offre}/accepter` | POST | ✅ | CLIENT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/offres/{offre}/fichiers` | POST | ✅ | INTERVENANT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/demarrer` | POST | ✅ | INTERVENANT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/etapes` | POST | ✅ | INTERVENANT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/en-route` | POST | ✅ | INTERVENANT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/livrer` | POST | ✅ | INTERVENANT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/confirmer` | POST | ✅ | CLIENT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/annuler` | POST | ✅ | CLIENT,INTERVENANT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/code-remise` | GET | ✅ | CLIENT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/code-remise/regenerer` | POST | ✅ | CLIENT | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/jeton-appel` | POST | ✅ | CLIENT,INTERVENANT | ⚠️ | `appel` | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/missions/{mission}/messages` | GET | ✅ | - | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ |
| `/api/v1/missions/{mission}/messages` | POST | ✅ | - | ⚠️ | `20,1` | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ | ⚠️ |
| `/api/v1/fichiers/{fichier}` | GET | ✅ | - | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/profil/piece` | POST | ✅ | INTERVENANT | - | - | ⚠️ | ⚠️ | - | - | - | ⚠️ |
| `/api/v1/paiements` | POST | ✅ | - | - | `paiement` | ⚠️ | - | - | - | - | ⚠️ |
| `/api/v1/paiements/{paiement}/otp` | POST | ✅ | - | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/paiements/{paiement}/confirmations` | POST | ✅ | - | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/paiements/{paiement}/litiges` | POST | ✅ | - | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/litiges/{litige}/resolution` | PATCH | ✅ | RESPONSABLE | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/moderation/detections` | GET | ✅ | RESPONSABLE | - | - | ⚠️ | ⚠️ | - | - | - | ⚠️ |
| `/api/v1/moderation/politique` | GET | ✅ | RESPONSABLE | - | - | ⚠️ | ⚠️ | - | - | - | ⚠️ |
| `/api/v1/moderation/restrictions` | GET | ✅ | RESPONSABLE | - | - | ⚠️ | ⚠️ | - | - | - | ⚠️ |
| `/api/v1/moderation/restrictions/{utilisateurId}/lever` | POST | ✅ | RESPONSABLE | - | - | ⚠️ | ⚠️ | - | - | - | ⚠️ |
| `/api/v1/moderation/statistiques` | GET | ✅ | RESPONSABLE | - | - | ⚠️ | ⚠️ | - | - | - | ⚠️ |
| `/api/v1/admin/intervenants/{profil}/validation` | PATCH | ✅ | RESPONSABLE | ⚠️ | - | ⚠️ | ⚠️ | ⚠️ | - | - | ⚠️ |
| `/api/v1/webhooks/psp` | POST | ❌ | - | - | `webhook` | - | - | - | - | - | ⚠️ |
| `/api/v1/health` | GET | ❌ | - | - | - | - | - | - | - | - | ✅ |

## Légende des symboles

- ✅ : Implémenté / Vérifié
- ❌ : Non applicable (route publique)
- ⚠️ : À vérifier / À compléter
- - : Non applicable

## Observations

### Limiteurs configurés
- `connexion` : login
- `inscription` : register
- `otp` : otp/verify
- `paiement` : paiements
- `webhook` : webhooks/psp
- `appel` : missions/{mission}/jeton-appel
- `20,1` : missions/{mission}/messages (hardcoded)

### À compléter
1. **Tests 401** : La plupart des routes n'ont pas de tests explicites pour 401
2. **Tests 403** : Tests de rôle manquants pour plusieurs routes
3. **Tests 404** : Tests d'autorisation objet manquants
4. **Autorisation objet** : La plupart des routes avec ressources imbriquées n'ont pas de vérification explicite
5. **Champs sensibles ignorés** : Vérifier que les responses n'exposent pas email/téléphone/nom
6. **Non-fuite contacts** : Test automatique à implémenter
