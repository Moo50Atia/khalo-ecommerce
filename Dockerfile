# Local verification image, including the PHP test suite.
FROM php:8.4-cli-bookworm AS runtime
RUN docker-php-ext-install -j2 pdo_mysql pcntl
WORKDIR /srv/khalo

FROM runtime AS phpdeps
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN apt-get update && apt-get install -y --no-install-recommends unzip libzip-dev && docker-php-ext-install zip
RUN --mount=type=cache,target=/tmp/composer COMPOSER_CACHE_DIR=/tmp/composer composer install --prefer-dist --no-scripts --no-interaction --no-progress

FROM node:22-bookworm-slim AS assets
WORKDIR /srv/khalo
COPY package*.json ./
RUN --mount=type=cache,target=/root/.npm npm ci --no-audit --no-fund
COPY --from=phpdeps /srv/khalo/vendor/laravel/framework/src/Illuminate/Pagination/resources/views vendor/laravel/framework/src/Illuminate/Pagination/resources/views
COPY resources resources
COPY *.config.js ./
RUN npm run build

FROM phpdeps
COPY . .
COPY --from=assets /srv/khalo/public/build public/build
RUN mkdir -p bootstrap/cache storage/app/public storage/framework/cache/data storage/framework/views storage/framework/sessions storage/logs && chown -R www-data:www-data bootstrap/cache storage && ln -s /srv/khalo/storage/app/public public/storage
USER www-data
CMD ["sh", "docker/local/start.sh"]
