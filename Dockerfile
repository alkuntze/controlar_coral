# syntax=docker/dockerfile:1
# Imagem de produção (EasyPanel). Mesmo padrão da landing page: build em etapas e serversideup/php.

########################################
# 1) Dependências PHP + rotas do Wayfinder
########################################
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --no-autoloader \
    --prefer-dist \
    --ignore-platform-reqs

COPY . .

# O front importa as rotas geradas pelo Wayfinder (resources/js/routes, actions, wayfinder).
RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi \
    && php artisan wayfinder:generate --with-form

########################################
# 2) Front (Vite/React)
########################################
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY . .
COPY --from=vendor /app/resources/js/routes ./resources/js/routes
COPY --from=vendor /app/resources/js/actions ./resources/js/actions
COPY --from=vendor /app/resources/js/wayfinder ./resources/js/wayfinder

RUN WAYFINDER_PRONTO=1 npm run build

########################################
# 3) Imagem final
########################################
# PHP 8.2, o mesmo do ambiente de desenvolvimento (o projeto fica no Laravel 12).
FROM serversideup/php:8.2-fpm-nginx AS runtime

ENV PHP_OPCACHE_ENABLE=1 \
    PHP_DATE_TIMEZONE=America/Sao_Paulo \
    PHP_UPLOAD_MAX_FILE_SIZE=20M \
    PHP_POST_MAX_SIZE=21M \
    AUTORUN_ENABLED=true \
    AUTORUN_LARAVEL_MIGRATION=true \
    AUTORUN_LARAVEL_STORAGE_LINK=true \
    SSL_MODE=off

USER root

# GD gera as miniaturas das fotos dos coralistas.
RUN install-php-extensions gd

WORKDIR /var/www/html

COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /app/vendor ./vendor
COPY --from=vendor --chown=www-data:www-data /app/bootstrap/cache ./bootstrap/cache
COPY --from=frontend --chown=www-data:www-data /app/public/build ./public/build

# storage/app vira volume no EasyPanel (partituras, áudios e fotos). As pastas já nascem com dono www-data,
# e o Docker copia esse dono para o volume novo na primeira montagem.
RUN mkdir -p storage/app/private storage/app/public storage/framework/cache storage/framework/sessions \
        storage/framework/views storage/logs \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

USER www-data

EXPOSE 8080
