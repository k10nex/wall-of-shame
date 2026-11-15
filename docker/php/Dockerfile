FROM composer:2 AS composer

FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        unzip \
        iputils-ping \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html