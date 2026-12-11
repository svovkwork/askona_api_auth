ARG PHP_VERSION=8.5
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json ./
RUN composer install --no-dev --no-autoloader --no-interaction --prefer-dist --ignore-platform-req=ext-pdo_mysql

FROM node:22-alpine AS frontend
WORKDIR /ui
COPY frontend/package*.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

FROM php:${PHP_VERSION}-fpm AS app
RUN docker-php-ext-install pdo_mysql && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
WORKDIR /var/www/html
COPY docker/php.ini /usr/local/etc/php/conf.d/application.ini
COPY --from=vendor /app/vendor ./vendor
COPY bootstrap.php migrate.php ./
COPY public/index.php public/index.php
COPY migrations migrations
COPY config config
COPY src src
CMD ["sh", "-ec", "php migrate.php && exec php-fpm"]

FROM nginx:stable-alpine AS web
COPY docker/nginx.conf /etc/nginx/conf.d/default.conf
COPY docker/fastcgi.conf /etc/nginx/auth-fastcgi.conf
COPY frontend/index.html frontend/style.css /usr/share/nginx/html/
COPY --from=frontend /ui/dist/app.js /usr/share/nginx/html/app.js
