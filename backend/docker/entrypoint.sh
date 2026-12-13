#!/bin/sh
# Start van de productie-container (compose.prod.yml). Er is geen databank, dus ook geen migraties.
set -eu

# storage/ is een volume. Bij een leeg volume bestaan de mappen van Laravel nog niet.
mkdir -p storage/app/feeds storage/app/private \
    storage/framework/cache/data storage/framework/sessions storage/framework/views \
    storage/logs

# Zonder APP_KEY start Laravel niet. Die moet in .env staan (zie docs/online.md).
if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY ontbreekt in .env (maak er een met: php artisan key:generate --show)" >&2
    exit 1
fi

# Config, routes en views in de cache: sneller, en .env wordt maar één keer gelezen.
php artisan optimize --no-interaction

exec docker-php-entrypoint "$@"
