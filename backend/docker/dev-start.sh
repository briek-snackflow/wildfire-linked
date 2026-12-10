#!/bin/sh
# Start van de backend-container bij lokaal ontwikkelen (docker-compose.yml).
set -e

# Nieuwe of gewijzigde pakketten uit composer.lock installeren.
composer install --no-interaction

# .env aanmaken als die er nog niet is, en de app-sleutel enkel zetten als hij nog leeg is.
if [ ! -f .env ]; then
    cp .env.example .env
fi
if ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate
fi

exec php artisan serve --host=0.0.0.0 --port=8000
