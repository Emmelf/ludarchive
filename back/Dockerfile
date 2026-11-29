# Base commune : PHP 8.5, Caddy, extensions et configuration du serveur
FROM dunglas/frankenphp:1-php8.5 AS base

WORKDIR /app

RUN install-php-extensions @composer apcu intl opcache pdo_pgsql zip

COPY frankenphp/Caddyfile /etc/frankenphp/Caddyfile

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]

# Développement : le code est monté par compose.override.yaml
FROM base AS dev

RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"

# Construction du front React en fichiers statiques
FROM node:lts-alpine AS front_build

WORKDIR /front

COPY --from=front package.json package-lock.json ./
RUN npm ci

COPY --from=front . .
RUN npm run build

# Production : le code est copié dans l'image, sans les outils de développement
FROM base AS prod

ENV APP_ENV=prod

RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction

COPY . .
RUN composer dump-autoload --no-dev --classmap-authoritative \
    && composer run-script --no-dev post-install-cmd

COPY --from=front_build /front/dist /app/front
