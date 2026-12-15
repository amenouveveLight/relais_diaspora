# relais_diaspora

Application web progressive (PWA) pour continuer , suivre et payer à distance des courses et des services au pays.

## Préréquis 

- Git (clé SSH Github configurée)
- Node.js 24 TLS 
- Docker Desktop (WSL 2) pour le back-end
- PHP 8.4  et composer (falcutatif : tout  passe docker )

## Réglages Git ( chacun, une fois)

   git config --global user.name "Votre nom " 
   git config --global user.email " votre-email@example.com "
   git config core.autocrlf input

## Front-end 

   cd frontend 
   npm run dev 
   npm run lint
   npm run build 
   npm run test

## Back-end (Docker) 

   cp .env.example .env
   cp backend/.env.example backend/.env

Remplacer les `Changes-me ` : le mot de passe PostgresSQL doit etre identique dans `.env` (`POSTGRES_PASSWORD`) et dans `backend /.env` (`DB_PASSWORD`). Ne jamais commiter un fichier `.env`.

   docker compose up -d 
   docker compose exec api composer install 
   docker compose exec api php artisan key:generate 
   docker compose exec api php artisan migrate 

## Travail en équipe 

- Une branche  par tache : `feature/...`, partant de `main` à jour 
- Une pull request par branche, relue par l' autre memebre avant fusion 
- Aucun commit direct sur `main `
- Aucun secret dans git 
 