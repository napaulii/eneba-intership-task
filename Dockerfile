# syntax=docker/dockerfile:1
#
# Two-stage build:
#   1. "build"   - installs PHP (no-dev) and Node dependencies and compiles the React frontend.
#   2. "runtime" - slim Apache + PHP image containing only what is needed to serve the app.
#
# Secrets are NEVER baked into the image: APP_KEY, database URL etc. are runtime env vars.

# ---------------------------------------------------------------- build stage
FROM php:8.4-cli-bookworm AS build

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip ca-certificates libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Node is only needed to compile the frontend (copied from the official image).
COPY --from=node:24-bookworm-slim /usr/local/bin/node /usr/local/bin/node
COPY --from=node:24-bookworm-slim /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s /usr/local/lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm

WORKDIR /app

# Dependency layers first so they are cached when only source code changes.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY package.json package-lock.json .npmrc ./
RUN npm ci

COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# The Vite build runs "php artisan wayfinder:generate", so Laravel must be able to boot.
# This throw-away key exists only inside this build stage and is not copied to the final image.
# It is passed inline (not ENV) so it is not stored as image metadata.
ENV APP_ENV=production \
    VITE_APP_NAME=PixelKeys
RUN export APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= \
    && php artisan package:discover --ansi \
    && npm run build \
    && rm -rf node_modules

# -------------------------------------------------------------- runtime stage
FROM php:8.4-apache-bookworm AS runtime

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Render (and most hosts) tell the container which port to listen on via $PORT.
ENV PORT=10000
RUN echo 'Listen ${PORT}' > /etc/apache2/ports.conf \
    && printf 'ServerName localhost\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/zz-hardening.conf \
    && a2enconf zz-hardening

COPY docker/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /var/www/html

# Only the application files needed at runtime (no sources of the frontend, no tests).
COPY --from=build /app/app ./app
COPY --from=build /app/bootstrap ./bootstrap
COPY --from=build /app/config ./config
COPY --from=build /app/database ./database
COPY --from=build /app/public ./public
COPY --from=build /app/resources/views ./resources/views
COPY --from=build /app/routes ./routes
COPY --from=build /app/storage ./storage
COPY --from=build /app/vendor ./vendor
COPY --from=build /app/artisan /app/composer.json ./

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000
ENTRYPOINT ["entrypoint.sh"]
