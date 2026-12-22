# Relais Diaspora

Application web progressive (PWA) pour commander, suivre et payer à distance des courses et des services au pays, sans jamais échanger ses contacts.

## Prérequis

- Git (clé SSH GitHub configurée)
- Node.js 24 LTS
- Docker Desktop (WSL 2) pour le back-end
- PHP 8.4 et Composer (facultatif : tout passe par Docker)

## Configuration initiale

```bash
# Réglages Git (une seule fois)
git config --global user.name "Votre nom"
git config --global user.email "votre-email@example.com"
git config core.autocrlf input

# Copier les fichiers d'environnement
cp .env.example .env
cp backend/.env.example backend/.env
```

**Important** : Remplacer les `CHANGE_ME` dans les fichiers `.env`. Le mot de passe PostgreSQL doit être identique dans `.env` (`POSTGRES_PASSWORD`) et dans `backend/.env` (`DB_PASSWORD`). Ne jamais commiter de fichier `.env`.

## Lancement en une commande

```bash
docker compose up -d
```

Cette commande démarre :
- PostgreSQL (base de données)
- Redis (cache, sessions, files)
- Nginx (proxy inverse)
- API Laravel
- Worker Laravel (webhooks, tâches)
- Simulateur PSP (paiement)

Une fois les conteneurs démarrés :

```bash
# Installer les dépendances PHP
docker compose exec api composer install

# Générer la clé Laravel
docker compose exec api php artisan key:generate

# Exécuter les migrations
docker compose exec api php artisan migrate

# Charger les données de démonstration
docker compose exec api php artisan db:seed
```

## Lecture de l'OTP en développement

En développement, le code OTP simulé est écrit dans les logs. Pour le lire :

```bash
docker compose logs api | grep "OTP"
```

Ou pour afficher en temps réel :

```bash
docker compose logs -f api | grep "OTP"
```

Le code OTP apparaît dans le format : `Code OTP envoyé : 123456`

## Comptes de démonstration

Après l'exécution des seeders, les comptes suivants sont disponibles :

| Rôle | Email | Mot de passe | Pseudonyme |
|------|-------|-------------|------------|
| Client | client@demo.com | Password123 | client_demo |
| Intervenant (validé) | livreur@demo.com | Password123 | livreur_demo |
| Intervenant (en attente) | livreur2@demo.com | Password123 | livreur2_demo |
| Responsable | responsable@demo.com | Password123 | responsable_demo |
| Administrateur | admin@demo.com | Password123 | admin_demo |

## Base de test

Les tests utilisent une base de données séparée avec le suffixe `_test`. Configuration dans `phpunit.xml` :

```env
DB_DATABASE=relais_diaspora_test
```

Pour exécuter les tests :

```bash
docker compose exec api vendor/bin/pest
```

Les migrations sont automatiquement exécutées sur la base de test avant chaque suite de tests.

## Ordre des migrations

Les migrations doivent être exécutées dans l'ordre suivant (dépendances des clés étrangères) :

1. `utilisateurs` (Module Identity)
2. `profils_intervenant` (Module Identity)
3. `codes_otp` (Module Identity)
4. `demandes` (Module Requests)
5. `lignes_course` (Module Requests)
6. `offres` (Module Requests)
7. `missions` (Module Requests)
8. `etapes_mission` (Module Requests)
9. `fichiers` (Module Requests)
10. `messages` (Module Messaging)
11. `detections` (Module Moderation)
12. `recidives_utilisateurs` (Module Moderation)
13. `paiements` (Module Payment)
14. `confirmations_paiement` (Module Payment)
15. `ecritures` (Module Payment)
16. `evenements_psp` (Module Payment)
17. `litiges` (Module Payment)
18. `parametres` (Module Requests)

## Conventions de branches

- **Branches fonctionnelles** : `feature/nom-de-la-fonctionnalité`
- **Branches de correction** : `fix/nom-du-bug`
- **Branches de documentation** : `docs/nom-de-la-doc`
- **Branche principale** : `main` (jamais de commit direct)

Workflow :
1. Créer une branche depuis `main` à jour
2. Travailler sur la branche
3. Faire une pull request vers `main`
4. Relue par l'autre membre du binôme
5. Fusion après approbation

## Front-end

```bash
cd frontend
npm install
npm run dev      # Développement
npm run build    # Production
npm run lint     # Linting
npm run test     # Tests
```

## Guide utilisateur

### Inscription

1. Choisissez votre rôle (CLIENT ou INTERVENANT)
2. Pour INTERVENANT, indiquez votre type (LIVREUR, PRESTATAIRE, GARDIEN)
3. Acceptez la politique de confidentialité
4. Le compte est créé en statut ACTIF (CLIENT) ou EN_ATTENTE (INTERVENANT)

### Connexion

1. Entrez votre e-mail et mot de passe
2. Un code OTP est envoyé (simulé en développement, voir logs)
3. Entrez le code OTP à 6 chiffres
4. Vous êtes connecté et recevez un jeton

### Publier une demande (Client)

1. Sélectionnez le type (COURSE, SERVICE, MAISON, CONSTRUCTION)
2. Remplissez les champs communs (titre, description, lieu)
3. Pour COURSE : ajoutez le budget maximum et les lignes d'articles
4. Pour SERVICE : ajoutez la catégorie et le rendez-vous
5. Pour MAISON : ajoutez la période et la fréquence des visites
6. Pour CONSTRUCTION : ajoutez la description du chantier
7. La demande est publiée (statut PUBLIEE)

### Déposer une offre (Intervenant validé)

1. Lisez les demandes publiées
2. Sélectionnez une demande
3. Proposez un prix et un délai
4. L'offre est créée (statut EN_ATTENTE)

### Accepter une offre (Client)

1. Lisez les offres reçues
2. Sélectionnez une offre
3. Acceptez-la
4. L'offre devient RETENUE, les autres REFUSEE
5. Une mission est créée (statut ATTRIBUEE)

### Suivre une mission (Intervenant)

1. Démarrer la mission (statut EN_COURS)
2. Déposer des étapes avec preuves (statut PREUVE_DEPOSEE)
3. Mettre en route (statut EN_ROUTE)
4. Livrer (statut LIVREE)

### Confirmer la réception (Client)

1. Générer le code de remise (6 chiffres)
2. Transmettre le code à l'intervenant
3. L'intervenant saisit le code
4. La mission est confirmée (statut CONFIRMEE)

### Payer (Client)

1. Initier le paiement pour la mission
2. Le PSP simule la confirmation des fonds
3. Confirmer avec OTP
4. L'intervenant confirme la réception
5. Le paiement est clôturé

### Signaler un problème

- Si un message contient un contact, il est masqué et une alerte est créée
- En cas de litige sur un paiement, le responsable peut trancher

## Documentation technique

- [Cahier des charges](docs/cahier-des-charges-relais-diaspora-8-jours.md)
- [Dictionnaire de données](docs/conception/dictionnaire_donnees_utf8.md)
- [Contrat OpenAPI](docs/openapi.yaml)
- [Architectural Decision Records](docs/adr/)
- [Diagrammes PlantUML](docs/diagrammes/)
- [Collection Bruno](bruno/collection.json)

## Auteurs

Projet réalisé par un binôme Simplon.co dans le cadre du projet de fin de séquence.
