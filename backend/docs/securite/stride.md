# Analyse de Menaces STRIDE

Ce document présente l'analyse de menaces STRIDE (Spoofing, Tampering, Repudiation, Information Disclosure, Denial of Service, Elevation of Privilege) pour les fonctionnalités critiques de l'application.

## Fonctionnalités Analysées

### 1. Messagerie Chat

| Catégorie | Menace | Description | Contrôle | Statut |
|-----------|--------|-------------|----------|--------|
| **S** - Spoofing | Usurpation d'identité dans le chat | Un attaquant se fait passer pour un autre utilisateur pour envoyer des messages frauduleux | - Authentification Sanctum avec jetons<br>- Vérification de l'appartenance à la conversation via `AutoriserParticipantConversation`<br>- Contrôle de rôle `ExigerRole` | ✅ Implémenté |
| **T** - Tampering | Modification de messages envoyés | Un intervenant modifie le contenu d'un message déjà envoyé pour changer sa signification | - Messages stockés en base de données avec `contenu_diffuse` (version modérée)<br>- `contenu_original` conservé pour audit<br>- Moderation automatique via `AnalyserMessage` | ✅ Implémenté |
| **R** - Repudiation | Dénis d'envoi de messages | Un utilisateur nie avoir envoyé un message compromettant | - `auteur_id` traçable dans chaque message<br>- `date_creation` horodaté<br>- Logs de traçabilité côté serveur | ✅ Implémenté |
| **I** - Information Disclosure | Fuite de messages privés | Accès non autorisé aux conversations d'autres utilisateurs | - Vérification stricte de l'appartenance à la conversation<br>- RLS implicite via validation d'accès<br>- Pas d'exposition des messages via API publique | ✅ Implémenté |
| **D** - Denial of Service | Spam de messages | Un utilisateur inonde une conversation de messages pour perturber le service | - Rate limiting configuré (`THROTTLE_MESSAGE=20,1`)<br>- Pas de websocket flood (modération synchrone)<br-> Queue pour traitement asynchrone | ⚠️ À renforcer |
| **E** - Elevation of Privilege | Accès admin via chat | Tentative d'accéder aux fonctions de modération via le chat | - Séparation stricte des rôles (CLIENT, INTERVENANT, RESPONSABLE, ADMINISTRATEUR)<br>- Middleware `ExigerRole` sur routes de modération<br>- Les utilisateurs ne peuvent pas s'auto-promouvoir | ✅ Implémenté |

### 2. Appels Vidéo (LiveKit)

| Catégorie | Menace | Description | Contrôle | Statut |
|-----------|--------|-------------|----------|--------|
| **S** - Spoofing | Usurpation d'identité en appel | Un attaquant rejoint un appel en se faisant passer pour un participant légitime | - Authentification LiveKit via tokens signés côté serveur<br>- Validation de l'appartenance à la mission<br>- Tokens uniques par appel | ✅ À implémenter |
| **T** - Tampering | Injection de contenu malveillant | Modification du flux vidéo/audio pour injecter du contenu inapproprié | - Contenu analysé par système de modération<br>- Signalement d'abus par les participants<br>- Capacité de mute/kick par RESPONSABLE | ⚠️ À implémenter |
| **R** - Repudiation | Dénis de participation | Un participant nie avoir participé à un appel avec contenu compromettant | - Logs LiveKit côté serveur<br>- Traçabilité des participants<br>- Enregistrement optionnel des appels | ⚠️ À implémenter |
| **I** - Information Disclosure | Interception d'appels | Un tiers écoute un appel privé sans autorisation | - Encryptions E2E (TLS + SRTP)<br>- Validation stricte des participants<br>- Pas de liens publics de partage | ✅ LiveKit gère |
| **D** - Denial of Service | Épuisement des ressources d'appel | Attaquant lance de nombreux appels pour saturer les serveurs LiveKit | - Rate limiting sur création d'appels<br>- Limite de durée d'appel<br>- Queue et priorisation des appels | ⚠️ À configurer |
| **E** - Elevation of Privilege | Accès admin via LiveKit | Tentative d'obtenir des droits admin sur les salles LiveKit | - Rôles LiveKit séparés des rôles applicatifs<br>- Gestion centralisée des permissions<br>- Validation côté serveur de chaque action | ⚠️ À implémenter |

### 3. Paiements (PSP)

| Catégorie | Menace | Description | Contrôle | Statut |
|-----------|--------|-------------|----------|--------|
| **S** - Spoofing | Webhook PSP falsifié | Un attaquant simule un webhook du PSP pour valider un paiement inexistant | - Signature HMAC du webhook avec `PSP_WEBHOOK_SECRET`<br>- Vérification de la signature avant traitement<br>- Tolérance d'horodatage (`TOLERANCE_WEBHOOK_SECONDES=300`) | ✅ Implémenté |
| **T** - Tampering | Modification du montant | Un attaquant modifie le montant d'un paiement en transit | - Montant validé côté serveur depuis le PSP<br>- Pas de confiance en l'input client<br>- Écritures comptables immuables (trigger PostgreSQL) | ✅ Implémenté |
| **R** - Repudiation | Dénis de paiement | Un client nie avoir effectué un paiement | - Preuves stockées dans `confirmations_paiement`<br>- Référence transaction PSP unique<br>- Logs détaillés des événements PSP | ✅ Implémenté |
| **I** - Information Disclosure | Fuite de données bancaires | Exposition des données de carte bancaire ou compte PSP | - Aucune donnée sensible stockée côté application<br>- Communication directe client-PSP<br>- PSP Simulator isolé dans réseau Docker | ✅ Implémenté |
| **D** - Denial of Service | Flood de paiements | Attaquant lance de nombreuses tentatives de paiement pour saturer le PSP | - Rate limiting strict (`THROTTLE_PAIEMENT=10,1`)<br>- Validation OTP pour confirmer paiement<br>- Blocage temporaire après échecs | ✅ Implémenté |
| **E** - Elevation of Privilege | Paiement sans autorisation | Tentative de payer au nom d'un autre utilisateur | - Le client doit être authentifié pour initier un paiement<br>- Validation de l'appartenance à la mission<br>- Le client ne peut payer que ses propres missions | ✅ Implémenté |

## Actions Recommandées

### Priorité Haute
1. **LiveKit Authentication** : Implémenter la génération de tokens signés côté serveur
2. **Rate Limiting Appels** : Configurer des limites sur la création de salons LiveKit
3. **Modération Appels** : Implémenter le système de signalement d'abus pour les appels

### Priorité Moyenne
1. **Enregistrement Appels** : Ajouter l'option d'enregistrement pour traçabilité légale
2. **Analyse Contenu Vidéo** : Intégrer la modération automatique sur les flux vidéo
3. **Monitoring LiveKit** : Mettre en place des alertes pour les anomalies d'utilisation

### Priorité Basse
1. **Transcription Appels** : Ajouter la transcription pour recherche et audit
2. **Analyse Comportementale** : Détection de patterns suspects dans les appels
3. **Reporting Avancé** : Tableaux de bord de sécurité pour les appels

## Références

- [OWASP ASVS](https://owasp.org/www-project-application-security-verification-standard/)
- [OWASP Top 10](https://owasp.org/www-project-top-ten/)
- [STRIDE Per Threat Model](https://learn.microsoft.com/en-us/azure/security/develop/threat-modeling-tool-threats)
