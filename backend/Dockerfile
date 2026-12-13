ARG PHP_VERSION=8.4

FROM composer:2 AS composer

# Lokaal ontwikkelen (docker-compose.yml): de code wordt als volume gemount, php artisan serve.
FROM php:${PHP_VERSION}-cli AS dev

# git en unzip heeft Composer nodig, intl en zip zijn PHP-extensies die Laravel gebruikt.
RUN apt-get update \
    && apt-get install --yes --no-install-recommends git unzip libicu-dev libzip-dev \
    && docker-php-ext-install intl zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload

EXPOSE 8000

CMD ["sh", "docker/dev-start.sh"]

# Vanaf hier de productie-image (compose.prod.yml), zoals in het teamproject: PHP met Apache erin.
# Zonder pdo_mysql en gdal, want hier is geen databank en geen GPX-omzetting.
FROM php:${PHP_VERSION}-apache-trixie AS base

# Alles in één RUN, zodat de bouwpakketten niet in een tussenlaag blijven zitten.
# libicu76 en libzip5 zijn nodig als de app draait, de -dev-pakketten enkel om intl en zip te bouwen.
RUN apt-get update \
    && apt-get upgrade --yes \
    && apt-get install --yes --no-install-recommends libicu76 libzip5 libicu-dev libzip-dev \
    && docker-php-ext-install intl zip \
    && apt-get purge --yes --auto-remove libicu-dev libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# Apache luistert op 8080 (daar stuurt Caddy in de frontend-container naartoe) en toont /app/public.
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
RUN a2enmod rewrite \
    && echo "Listen 8080" > /etc/apache2/ports.conf

WORKDIR /app

# vendor/ bouwen zonder dev-pakketten.
FROM base AS build

RUN apt-get update \
    && apt-get install --yes --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
ENV COMPOSER_ALLOW_SUPERUSER=1

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --no-progress

COPY . .
RUN composer dump-autoload --optimize --classmap-authoritative --no-dev \
    && php artisan package:discover --ansi

# De image die online draait: Apache en de code, zonder Composer.
FROM base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

# De bouwtools uit de PHP-image zijn enkel nodig om extensies te bouwen. Apache draait als www-data
# (poort 8080 heeft geen root nodig), dus deze mappen moeten van www-data zijn.
RUN apt-get purge --yes --auto-remove $PHPIZE_DEPS libc6-dev \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && mkdir -p /var/run/apache2 /var/lock/apache2 \
    && chown -R www-data:www-data /var/run/apache2 /var/lock/apache2

COPY docker/php.ini "$PHP_INI_DIR/conf.d/zz-app.ini"
COPY --chmod=0755 docker/entrypoint.sh /usr/local/bin/app-entrypoint
COPY --from=build --chown=www-data:www-data /app /app

USER www-data

EXPOSE 8080

HEALTHCHECK --interval=15s --timeout=5s --start-period=30s --retries=3 \
    CMD curl --fail --silent --output /dev/null http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["app-entrypoint"]
CMD ["apache2-foreground"]
