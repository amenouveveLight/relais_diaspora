up:

  docker composer up -d

down:
  docker compose down

migrate:
  docker compose  exex api php artisan migrate

test:

  docker compose exec api php artisan test

lint:

   docker compose exec api ./vendor/bin/pint --test
   docker compose exec api ./vendor/bin/phpstan analyse --memory-limit=512M

