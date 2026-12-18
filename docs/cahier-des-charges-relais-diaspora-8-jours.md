**GBADAMASSI Abdou-Akim**
Ingénieur logiciel senior · Expert Odoo ERP · Data Scientist · CTO de FIT-Entreprises
Formateur · ADN Golfe 1 / Simplon.co
gbadamassia@gmail.com · abdou-akim@ingenieur-gbadamassi.com
Lomé, Togo

---

# CAHIER DES CHARGES · PROJET DE FIN DE SÉQUENCE

# Relais Diaspora

*Une application web progressive (PWA) pour commander, suivre et payer à distance des courses et des services au pays, sans jamais échanger ses contacts.*

| DURÉE | ÉQUIPE | LIVRABLE | ARGENT |
|---|---|---|---|
| **8 jours** | **Binôme** (2 apprenants) | **PWA + API** (prête pour le mobile) | **Simulé** (aucun argent réel) |

## Fiche du binôme à compléter

| Champ | Valeur |
|---|---|
| Apprenant A (nom et prénoms) | |
| Apprenant B (nom et prénoms) | |
| Dépôt Git | |
| Date de lancement (J1) | |
| Date de soutenance (J8) | |

> Chers apprenants, je suis votre commanditaire et votre formateur. En 8 jours, vous concevez, développez, testez et déployez une première version qui fonctionne. Je préfère un périmètre réduit, solide et expliqué à un périmètre large et fragile.

## Sommaire

1. Contexte et problématique
2. Organisation en binôme et pédagogie Simplon
3. Périmètre fonctionnel
4. Règles métier à respecter
5. Technologies obligatoires
6. Architecture système et sécurité
7. Planning des 8 jours
8. Conception, tests et DevOps
9. Livrables à remettre à J8
10. Compétences et évaluation

---

## 01 Contexte et problématique

Vivre loin du pays n'efface pas les responsabilités. Il faut ravitailler un parent, régler une démarche, entretenir une maison inoccupée ou faire avancer un chantier. La personne à l'étranger décide et paie, mais elle ne voit ni ne contrôle ce qui se passe sur place.

> **405,8 milliards FCFA · Togo · 2024**
> Transferts de fonds des migrants reçus par le Togo (flux bruts entrants, source BCEAO[^1]).
> Ce chiffre montre le poids du lien entre la diaspora et le pays. Il ne mesure pas le marché de votre application.

### Scénario de travail (personnages fictifs)

Akouvi, installée à Montréal, veut que sa mère à Lomé reçoive les provisions du mois. Elle demande aussi à quelqu'un de veiller sur la maison familiale, inoccupée, et de suivre la reprise d'un mur. Koffi, livreur, cherche des missions régulières et veut être payé sans contestation. Un responsable de la plateforme vérifie les comptes, surveille les alertes et tranche les litiges.

| Aujourd'hui | Risque | Réponse attendue de votre application |
|---|---|---|
| Un proche sert d'intermédiaire | Dépendance, malentendus | Intervenants inscrits et validés, offres comparables |
| Nouvelles par appels et messages dispersés | Aucune preuve, aucun historique | Étapes horodatées, photos, reçu, code de remise |
| Argent envoyé avant le travail | Mission non faite, montant contesté | Fonds bloqués, puis confirmation de réception |
| Numéros échangés librement | Harcèlement, transaction hors plateforme | Chat et appels intégrés, contacts masqués et détectés |
| Aucun arbitre | Conflit sans issue | Litige traité par un responsable, décision tracée |

**Problématique.** Comment permettre à une personne située à l'étranger de confier une mission au pays, d'en vérifier chaque étape et de la payer en confiance, sans que les deux parties ne connaissent leurs contacts personnels ?

### Objectifs mesurables à J8

1. Publier une demande depuis un téléphone en moins de 3 minutes.
2. Dérouler une mission complète, de la publication à la clôture du paiement, avec preuves.
3. Discuter et s'appeler sans qu'aucun numéro ni e-mail ne soit visible.
4. Bloquer au moins 90 % des tentatives d'échange de contact de votre corpus de test.
5. Lancer toute la plateforme avec une seule commande, `docker compose up`.

| Dans le périmètre | Hors périmètre |
|---|---|
| PWA, API, chat, appel audio, paiement simulé, back-office minimal | Application mobile native (projet suivant, branché sur votre API) |
| Courses, services, maisons vides, suivi de construction | Argent réel, SMS réels, données personnelles réelles |
| Interface en français, pensée d'abord pour le téléphone | Appels vidéo, microservices, Kubernetes (bonus seulement) |

---

## 02 Organisation en binôme et pédagogie Simplon

Vous apprenez en faisant, à partir d'une situation professionnelle, dans l'esprit de la pédagogie active de Simplon[^2]. La théorie arrive quand votre projet en a besoin.

| Principe | Votre pratique pendant les 8 jours |
|---|---|
| Apprendre en faisant | Une preuve qui fonctionne à la fin de chaque journée |
| Apprendre à apprendre | 30 minutes de recherche, puis le binôme, un autre binôme, enfin moi |
| Pair à pair | Pilote et copilote ; aucune fusion de code sans relecture de l'autre |
| Agilité | Point debout de 10 minutes le matin, démonstration de 5 minutes le soir |
| Veille | Une fiche courte par jour, à tour de rôle : sécurité, PWA, WebRTC, DevOps |
| Réflexivité | Journal de bord individuel : ce que j'ai fait, bloqué, compris |

**Rotation obligatoire.** De J1 à J4, A pilote le back-end et B le front-end. De J5 à J8, les rôles s'inversent. Le DevOps, la sécurité et les tests sont communs. Les assistants IA sont autorisés pour apprendre et relire ; vous les déclarez et vous expliquez chaque ligne livrée.

---

## 03 Périmètre fonctionnel

Construisez un seul moteur de demandes avec quatre types (course, service, maison, construction). Seuls quelques champs changent d'un type à l'autre : c'est la clé pour tenir en 8 jours.

| Rôle | Droits principaux |
|---|---|
| Client | Publie une demande, choisit une offre, suit, discute, paie, confirme |
| Intervenant (livreur, prestataire, gardien) | S'inscrit, joint sa pièce fictive, propose une offre, déclare les étapes, confirme la réception |
| Responsable | Valide les intervenants, traite les alertes et les litiges |
| Administrateur | Gère les rôles et les paramètres (données initiales acceptées) |

| ID | Module | Attendu | Prio. |
|---|---|---|---|
| F1 | Comptes | Inscription, connexion, code OTP simulé, rôles, validation des intervenants | M |
| F2 | Courses | Liste d'articles, budget plafond, lieu, délai, reçu d'achat | M |
| F3 | Services | Catégorie, description, rendez-vous, compte rendu | M |
| F4 | Maisons vides | Annonce, candidatures, période, rapport avec photos ; adresse visible après choix | M |
| F5 | Construction | Description, devis, preuves photo datées | M |
| F6 | Offres | Proposition de prix et de délai, choix par le client | M |
| F7 | Suivi | Publiée, attribuée, en cours, preuve déposée, en route, livrée, confirmée, annulée | M |
| F8 | Remise | Code à usage unique à saisir pour valider la livraison | M |
| F9 | Chat | Temps réel, rattaché à la mission, historique | M |
| F10 | Détection | Blocage des contacts et alerte au responsable (section 04) | M |
| F11 | Appel audio | Dans l'application, sans numéro | M |
| F12 | Paiement | Séquestre simulé et double confirmation (section 04) | M |
| F13 | Back-office | Validation des comptes, liste des alertes et des litiges | M |
| F14 | PWA | Installable, page hors connexion, missions consultables sans réseau | M |
| F15 | Notifications | Web Push | S |
| F16 | Avis et jalons | Note après clôture ; paiement par jalon en construction | S |
| F17 | Bonus | Classifieur Python pour la détection, appel vidéo, tableau de supervision | C |

*M : obligatoire. S : important, après tous les M. C : bonus.*

---

## 04 Règles métier à respecter

### A. Aucun contact visible

Politique de la plateforme : personne ne voit les coordonnées d'autrui. Le moteur analyse chaque texte côté serveur, avant sa diffusion : chat, descriptions, commentaires et profils. Les utilisateurs en sont informés avant leur premier message.

| À détecter | Exemples de test | Action |
|---|---|---|
| Numéro, même déguisé | « 90 12 34 56 », « neuf zéro un deux… », « 9O.l2.34.56 » | Masquer, avertir |
| E-mail, lien, réseau social | « nom arobase gmail », « mon WhatsApp », « @pseudo » | Masquer, avertir |
| Contact d'un responsable | « donne-moi le numéro du responsable », « give me your manager's contact » | Rappeler la politique, créer une alerte |
| Contournement | « on continue hors de l'appli », numéro coupé en plusieurs messages | Alerter le responsable |
| Récidive | 3 détections en 7 jours (paramétrable) | Restreindre ; un humain décide |

**Chaîne attendue :** normaliser le texte, appliquer règles et dictionnaire, calculer un score, décider, journaliser.

**Preuve :** un corpus de 60 messages (30 à bloquer, 30 légitimes), rappel ≥ 90 %, précision ≥ 85 %. Prix, quantités, dates et numéros de commande doivent passer. Je testerai aussi vos règles avec des messages inconnus.

**Appels :** jeton de courte durée délivré aux seuls participants, identité affichée sous pseudonyme, relais TURN en ligne pour masquer les adresses IP, aucun enregistrement. L'API ne renvoie jamais le téléphone ni l'e-mail d'un autre utilisateur : un test automatisé le prouve.

### B. Paiement : tant que l'autre n'a pas confirmé, ça attend

| Étape | État | Description |
|---|---|---|
| 1 | **INITIÉ** | Le client lance le paiement. |
| 2 | **ATTENTE FONDS** | Le prestataire simulé doit confirmer par webhook. |
| 3 | **SÉQUESTRÉ** | Argent bloqué. La mission démarre. |
| 4 | **VERSEMENT ENVOYÉ** | Le client a validé la remise. |
| 5 | **ATTENTE CONFIRMATION** | L'intervenant vérifie son compte. |
| 6 | **CLÔTURÉ** | Réception confirmée, reçu généré. |

**Litige :** depuis l'état 3 (contestation) ou 5 (non reçu, délai de 72 h dépassé, paramétrable). Un responsable verse ou rembourse, et sa décision est tracée.

| Règle | Exigence |
|---|---|
| Machine à états | Contrôlée côté serveur ; toute transition non prévue est refusée |
| Idempotence | Un double clic ou un webhook rejoué ne produit qu'un seul effet |
| Webhook | Signature HMAC et horodatage vérifiés |
| Montants | Entiers en FCFA (XOF) ; journal d'écritures jamais modifié ni supprimé |
| Confirmation | Code OTP simulé ; preuve ou référence du versement conservée |

Vous développez le simulateur de prestataire (succès, échec, retard, rejeu). Conserver l'argent de tiers est une activité réglementée : une mise en production passerait par un acteur agréé.

---

## 05 Technologies obligatoires

La pile est imposée à tous les binômes. Vous gagnez du temps et je compare les travaux sur la même base. Fixez les versions dans vos fichiers de dépendances et vos images Docker.

| Couche | Technologie et version | À quoi elle sert |
|---|---|---|
| Langage serveur | PHP 8.4, orienté objet | Règles métier en couches |
| API | Laravel 13[^3] · Sanctum | API REST `/api/v1`, jetons web et mobile, validation, droits |
| Temps réel | Laravel Reverb · Laravel Echo | Chat et suivi des étapes par WebSocket |
| Tâches | Files Laravel sur Redis | Webhooks, relances, notifications |
| Base de données | PostgreSQL 18[^4] | Données métier et journal des paiements |
| Cache et files | Redis | Sessions, limitation de débit, files |
| Fichiers | Disque privé Laravel (volume Docker) | Photos et reçus, servis après contrôle des droits |
| Front-end | React 19[^5] · TypeScript · Vite | Interface mobile d'abord |
| PWA | vite-plugin-pwa (Workbox) · IndexedDB | Installation, cache, mode hors connexion |
| Style et données | Tailwind CSS · React Router · TanStack Query | Interface, navigation, synchronisation |
| Appels | LiveKit[^6] (WebRTC) et son SDK JavaScript | Appel audio sans numéro |
| Outils front | Node.js 24 LTS[^7] | Construction et tests du front |
| Conteneurs | Docker · Docker Compose · Nginx | Environnement identique, réseaux cloisonnés |
| Pare-feu applicatif (WAF) | ModSecurity · OWASP CRS[^10] · image `owasp/modsecurity-crs:4.25-lts-nginx` | Filtre les requêtes HTTP en frontal, devant Nginx |
| CI/CD | Git · GitHub · GitHub Actions | Contrôles automatiques à chaque pull request |
| Tests | Pest · Vitest · Playwright · Lighthouse | Unitaires, API, bout en bout, PWA |
| Qualité et sécurité | Pint · Larastan · ESLint · gitleaks · Trivy | Style, analyse, secrets, vulnérabilités |
| Contrat d'API | OpenAPI (`openapi.yaml`) · Swagger UI · Bruno ou Postman | Document remis à la future équipe mobile |
| Conception | Figma · Looping (MERISE) · PlantUML ou draw.io | Maquettes, données, diagrammes |

**Interdit :** Firebase, Supabase ou un outil no-code à la place de votre API ; un service externe qui fait la détection à votre place ; de l'argent ou des données réelles ; un secret dans Git.

**Piège à anticiper :** le micro et l'installation de la PWA exigent HTTPS ou `localhost`. Testez l'appel avec deux navigateurs sur votre poste, puis en ligne en HTTPS. En local, LiveKit tourne en conteneur en mode développement.

**Limite du WAF :** il n'inspecte ni les messages échangés dans un WebSocket ouvert ni l'audio WebRTC. Envoyez les messages du chat par l'API ; le WAF ne remplace jamais la validation côté serveur.

---

## 06 Architecture système et sécurité

Un monolithe modulaire, API d'abord : Identité, Demandes, Messagerie, Modération, Paiement. Les couches présentation, cas d'usage, domaine et infrastructure restent séparées.

```text
CLIENTS
  PWA React (aujourd'hui)        Application mobile (ensuite, même API)
                 │
        HTTPS · WebSocket · WebRTC
                 ▼
RÉSEAU « EDGE » : seuls le WAF et LiveKit publient des ports
  1 · WAF (HTTPS, ModSecurity + CRS)
  2 · Nginx (PWA, API, WebSocket)
  LiveKit (appels audio, hors WAF)
                 ▼
RÉSEAU « APP » : privé
  API Laravel /api/v1 · Reverb (temps réel) · Worker (files) · Simulateur paiement
                 ▼
RÉSEAU « DATA » : internal: true, aucun port publié
  PostgreSQL (données) · Redis (cache et files)
```

### Points d'entrée minimaux de l'API (à compléter)

| Méthode et route | Rôle |
|---|---|
| `POST /api/v1/auth/register` · `/auth/login` | Compte et jeton |
| `GET POST /api/v1/requests` | Lister et publier les demandes |
| `POST /api/v1/requests/{id}/offers` | Proposer une offre |
| `POST /api/v1/missions/{id}/steps` | Déclarer une étape avec preuve |
| `GET POST /api/v1/missions/{id}/messages` | Chat filtré |
| `POST /api/v1/missions/{id}/call-token` | Jeton d'appel |
| `POST /api/v1/payments` · `/payments/{id}/confirm` | Payer et confirmer |
| `POST /api/v1/webhooks/psp` | Notification signée du simulateur |

### Liste de contrôle sécurité

| Domaine | Exigence à prouver |
|---|---|
| Accès | Mots de passe hachés, jetons révocables, droits par rôle et par objet (tests d'accès interdit) |
| Entrées | Validation serveur ; protections injection, XSS et CSRF ; en-têtes de sécurité |
| Abus | Limitation de débit sur la connexion, l'OTP, le chat et le paiement |
| Pare-feu applicatif | Injection SQL et XSS de test refusées (403) sur votre plateforme ; parcours légitimes intacts ; exclusions ciblées et justifiées |
| Fichiers et secrets | Type et taille contrôlés, métadonnées photo supprimées ; variables d'environnement, analyse gitleaks |
| Menaces | Tableau menaces et parades (méthode STRIDE) pour le chat, l'appel et le paiement |
| Données personnelles | Loi togolaise n° 2019-014[^8] : consentement, finalité, durée de conservation, suppression |

---

## 07 Planning des 8 jours

Chaque journée se termine par une preuve montrée au formateur. En cas de retard, retirez les modules S et C, jamais les tests ni la sécurité.

| Jour | Pilote back-end | Pilote front-end | Preuve du soir |
|---|---|---|---|
| **J1** Conception | Dictionnaire, MCD, MLD, contrat OpenAPI | Personas, parcours, maquettes Figma | Ensemble : backlog, architecture, menaces. Conception validée |
| **J2** Socle | Laravel, migrations, comptes, rôles | React, coquille PWA, écrans de connexion | Ensemble : Docker, 3 réseaux, WAF en détection, CI. Pipeline vert |
| **J3** Demandes | Quatre types, offres, droits, tests | Formulaires, listes, choix d'une offre | Demande publiée et attribuée |
| **J4** Suivi | États, preuves, code de remise, événements | Écran intervenant, frise en temps réel | Course complète de bout en bout |
| **J5** Chat (rôles inversés) | Messages, détection, corpus, alertes | Chat, avertissements, écran des alertes | Rappel et précision mesurés |
| **J6** Paiement | Simulateur, webhooks, journal, tests | Paiement, confirmation, litige | Succès, échec, rejeu et litige |
| **J7** Appels et qualité | Jeton LiveKit, WAF en blocage, analyses | Écran d'appel, hors connexion, accessibilité | Ensemble : Playwright. Appel réussi, rapports |
| **J8** Livraison | Images, déploiement, procédure de retour arrière | Recette, guide, vidéo de démonstration | Code gelé à la mi-journée. Soutenance |

---

## 08 Conception, tests et DevOps

| Étape | Attendu |
|---|---|
| Modélisation (J1) | Personas, user stories priorisées, cas d'utilisation, dictionnaire, MCD, MLD |
| Comportements | Diagrammes d'états (mission, paiement) et de séquence (paiement, appel), avant de coder |
| Architecture | Schéma de déploiement et au moins 3 fiches de décision (ADR) |
| Tests unitaires et API | Toutes les transitions de paiement ; droits d'accès ; détection sur le corpus |
| Tests de bout en bout | 2 parcours Playwright au minimum : course complète, message bloqué |
| PWA | Audit d'accessibilité Lighthouse ≥ 90, installation et mode hors connexion démontrés |
| Pipeline CI | Lint, analyse statique, tests, gitleaks, construction des images, analyse Trivy |
| Déploiement cloisonné (M) | Docker Compose, utilisateur non root, réseaux séparés, contrôles de santé |
| WAF (M) | En frontal : DetectionOnly à J2, lecture des journaux, puis blocage (On) à J7, niveau de paranoïa 1 |
| Mise en ligne (S) | HTTPS sur le serveur que je vous attribue ou que vous choisissez, déploiement par le pipeline |

Une tâche est terminée quand le code est relu par l'autre membre, les tests passent, le contrat d'API est à jour et la fonction tourne dans Docker.

---

## 09 Livrables à remettre à J8

| N° | Livrable | Auteur |
|---|---|---|
| L1 | Dépôt Git avec README (lancement en une commande) et comptes de démonstration | Binôme |
| L2 | Dossier de conception et d'architecture, fiches de décision | Binôme |
| L3 | Contrat OpenAPI et collection Bruno ou Postman | Binôme |
| L4 | PWA et API fonctionnelles, fichiers Docker, configuration du WAF, pipeline CI | Binôme |
| L5 | Corpus de détection, résultats des tests, dossier de sécurité (preuves du WAF comprises) | Binôme |
| L6 | Guide utilisateur d'une page et vidéo de démonstration de 3 minutes | Binôme |
| L7 | Journal de bord, fiches de veille, preuves par compétence (liens vers les commits) | Chacun |

---

## 10 Compétences et évaluation

Référentiel retenu : titre Concepteur développeur d'applications, RNCP37873[^9]. Niveaux : 1 imiter, 2 adapter, 3 transposer. Chaque compétence est validée individuellement.

| N° | Compétence | Niveau | Preuve |
|---|---|---|---|
| C1 | Installer et configurer son environnement de travail | 2 | J2 |
| C2 | Développer des interfaces utilisateur | 2 | J3 à J7 |
| C3 | Développer des composants métier | 2 | J3 à J6 |
| C4 | Contribuer à la gestion d'un projet informatique | 2 | Backlog, journal |
| C5 | Analyser les besoins et maquetter une application | 2 | J1 |
| C6 | Définir l'architecture logicielle d'une application | 1 | J1, fiches ADR |
| C7 | Concevoir et mettre en place une base de données relationnelle | 2 | J1, J2 |
| C8 | Développer des composants d'accès aux données SQL et NoSQL | 1 | PostgreSQL, Redis |
| C9 | Préparer et exécuter les plans de tests | 2 | J6, J7 |
| C10 | Préparer et documenter le déploiement | 1 | J8 |
| C11 | Contribuer à la mise en production dans une démarche DevOps | 1 | J2, J8 |

**Note finale = 60 % note du binôme + 40 % note individuelle.** Soutenance de 30 minutes (15 de démonstration, 15 de questions), puis 10 minutes par apprenant : expliquer son code et le modifier en direct.

### Barème du binôme

| Axe | Critère de performance | Points |
|---|---|---|
| Conception | Modèles cohérents avec le code | 15 |
| PWA | Installable, responsive, accessible, utilisable hors connexion | 15 |
| API et métier | Couches respectées, contrat tenu, quatre types de demandes | 15 |
| Chat, détection, appel | Aucun contact exposé, seuils atteints, appel réussi | 15 |
| Paiement | Double confirmation, idempotence, litige | 10 |
| Sécurité | Liste de contrôle prouvée, WAF bloquant sans gêner les parcours | 10 |
| Tests | Cibles de la section 08 | 5 |
| DevOps | Pipeline, conteneurs, cloisonnement | 10 |
| Soutenance et documentation | Clarté et maîtrise | 5 |
| **Total** | | **100** |

### Grille individuelle

| Axe | Critère de performance | Points |
|---|---|---|
| Maîtrise technique | Explique et modifie son code en direct | 40 |
| Contribution | Commits et relectures réguliers, rôles tenus | 30 |
| Démarche | Veille, journal de bord, résolution de problèmes | 20 |
| Coopération | Entraide et communication dans le binôme | 10 |
| **Total** | | **100** |

**Défauts bloquants** (compétences non validées tant qu'ils ne sont pas corrigés) : contact d'un utilisateur visible par un autre ; paiement clôturé sans confirmation ni décision d'un responsable ; secret publié dans Git ; plateforme qui ne démarre pas avec Docker Compose ; code que son auteur ne sait pas expliquer.

---

*Bon projet. Livrez petit, testez tôt et demandez des retours chaque jour.*

**Le formateur**
GBADAMASSI Abdou-Akim
Fait à Lomé, le ………………

**Le binôme (lu et compris)**
Apprenant A :
Apprenant B :

---

## Sources

[^1]: Banque de France, monographie Togo 2024 (données BCEAO).
[^2]: Simplon, pédagogie active.
[^3]: Laravel, notes de version.
[^4]: PostgreSQL, versions.
[^5]: React, annonce de la version 19.3.
[^6]: LiveKit, auto-hébergement.
[^7]: Node.js, versions.
[^8]: Togo, loi n° 2019-014.
[^9]: France compétences, RNCP37873.
[^10]: OWASP CRS, installation et images Docker.

---

*GBADAMASSI Abdou-Akim · Formateur · Relais Diaspora · Cahier des charges · 8 jours · gbadamassia@gmail.com · abdou-akim@ingenieur-gbadamassi.com*
