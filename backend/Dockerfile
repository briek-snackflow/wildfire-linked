# Enkel voor lokaal ontwikkelen. De code wordt als volume gemount (zie docker-compose.yml).
FROM php:8.4-cli AS dev

# git en unzip heeft Composer nodig, intl en zip zijn PHP-extensies die Laravel gebruikt.
RUN apt-get update \
    && apt-get install --yes --no-install-recommends git unzip libicu-dev libzip-dev \
    && docker-php-ext-install intl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload

EXPOSE 8000

CMD ["sh", "docker/dev-start.sh"]
